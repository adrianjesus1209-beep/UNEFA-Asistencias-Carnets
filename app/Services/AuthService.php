<?php

namespace App\Services;

use App\DAO\Contracts\AuditLogDAOInterface;
use App\DAO\Contracts\FailedAttemptDAOInterface;
use App\DAO\Contracts\VerificationCodeDAOInterface;
use App\Models\UserAccount;
use App\Support\AuthMessages;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthService
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_MINUTES = 15;
    private const DEFAULT_DEVICE = 'mobile-app';
    private const TOKEN_TTL_HOURS = 12;
    private const DIRECTOR_CODE_TTL_DAYS = 180;
    private const DIRECTOR_CODE_TYPE = '2FA_Login';

    public function __construct(
        private readonly FailedAttemptDAOInterface $failedAttempts,
        private readonly AuditLogDAOInterface $auditLogs,
        private readonly VerificationCodeDAOInterface $verificationCodes,
    ) {}

    /**
     * @return array{ok: bool, user?: UserAccount, role?: string, message?: string, status?: int}
     */
    public function attemptLogin(
        string $loginInput,
        string $password,
        string $ip,
        string $channel,
        ?string $directorCode = null
    ): array {
        $throttleKey = $channel . ':' . sha1(Str::lower($loginInput) . '|' . $ip);

        if ($this->isRateLimited($throttleKey, $ip, $channel)) {
            $status = str_starts_with($channel, 'api') ? 429 : 423;

            return [
                'ok'      => false,
                'status'  => $status,
                'message' => AuthMessages::tooManyAttempts($this->remainingMinutes($throttleKey)),
            ];
        }

        $user = $this->findUserByIdentifier($loginInput);

        if (!$this->hasValidCredentials($user, $password)) {
            $this->registerFailure($throttleKey, $ip, $channel, $loginInput, $user);

            return [
                'ok'      => false,
                'status'  => 401,
                'message' => AuthMessages::invalidCredentials(),
            ];
        }

        $activeRole = $user->primaryActiveRoleName();

        if ($activeRole === null) {
            return [
                'ok'      => false,
                'status'  => 403,
                'message' => AuthMessages::noActiveRole(),
            ];
        }

        if ($this->requiresDirectorCode($user)) {
            $validation = $this->validateDirectorCode((int) $user->id, $directorCode);

            if (!$validation['ok']) {
                $this->registerFailure($throttleKey, $ip, $channel, $loginInput, $user);

                return [
                    'ok'      => false,
                    'status'  => 403,
                    'message' => $validation['message'],
                ];
            }
        }

        RateLimiter::clear($throttleKey);
        $this->failedAttempts->clear($ip, $channel);

        return [
            'ok'   => true,
            'user' => $user,
            'role' => $activeRole,
        ];
    }

    /**
     * Genera un código de acceso de 180 días para el Director y lo guarda en verification_code.
     * Marca cualquier código previo no usado como is_used = 1.
     *
     * @param int $userId
     * @param int $ttlDays
     * @return array{code: string, expires_at: string}
     */
    public function generateAndStoreDirectorCode(int $userId, int $ttlDays = self::DIRECTOR_CODE_TTL_DAYS): array
    {
        $code = strtoupper(Str::random(6));
        $expiresAt = now()->addDays(max(1, $ttlDays));

        DB::transaction(function () use ($userId, $code, $expiresAt) {
            $this->verificationCodes->invalidateActiveCodes($userId, self::DIRECTOR_CODE_TYPE);
            $this->verificationCodes->createCode($userId, $code, self::DIRECTOR_CODE_TYPE, $expiresAt);
        });

        return [
            'code'       => $code,
            'expires_at' => $expiresAt->toDateTimeString(),
        ];
    }

    /**
     * Valida el código del Director (reutilizable hasta que venza o se cambie).
     * Si está vencido, lo marca como usado (is_used = 1), avisa y genera uno nuevo por 180 días.
     *
     * @return array{ok: bool, message?: string}
     */
    private function validateDirectorCode(int $userId, ?string $directorCode): array
    {
        $providedCode = strtoupper(trim((string) ($directorCode ?? '')));

        if ($providedCode === '') {
            return [
                'ok'      => false,
                'message' => AuthMessages::directorCodeRequired(),
            ];
        }

        return DB::transaction(function () use ($userId, $providedCode) {
            $now = now();

            $matchingCode = $this->verificationCodes->findActiveCodeByValue(
                $userId,
                self::DIRECTOR_CODE_TYPE,
                $providedCode
            );

            if ($matchingCode) {
                if ($now->greaterThanOrEqualTo($matchingCode->expires_at)) {
                    $this->verificationCodes->markCodeAsUsed((int) $matchingCode->id);
                    $this->generateAndStoreDirectorCode($userId, self::DIRECTOR_CODE_TTL_DAYS);

                    return [
                        'ok'      => false,
                        'message' => AuthMessages::directorCodeExpired(),
                    ];
                }

                return ['ok' => true];
            }

            $expiredActive = $this->verificationCodes->findExpiredActiveCode(
                $userId,
                self::DIRECTOR_CODE_TYPE
            );

            if ($expiredActive) {
                $this->verificationCodes->markCodeAsUsed((int) $expiredActive->id);
                $this->generateAndStoreDirectorCode($userId, self::DIRECTOR_CODE_TTL_DAYS);

                return [
                    'ok'      => false,
                    'message' => AuthMessages::directorCodeExpired(),
                ];
            }

            return [
                'ok'      => false,
                'message' => AuthMessages::directorCodeInvalid(),
            ];
        });
    }

    private function requiresDirectorCode(UserAccount $user): bool
    {
        return $user->roles()
            ->wherePivot('is_active', 1)
            ->whereIn('role_name', ['Director', 'Super Administrator'])
            ->exists();
    }

    public function resolveDashboardRoute(string $roleName): string
    {
        return match ($roleName) {
            'Super Administrator', 'Director' => route('dashboard.director'),
            'Academic Coordinator'            => route('dashboard.coordinador'),
            'Teacher'                         => route('dashboard.profesor'),
            'Student'                         => route('dashboard.estudiante'),
            default                           => route('login'),
        };
    }

    public function issueMobileToken(UserAccount $user, ?string $deviceName, string $ip): string
    {
        $resolvedDevice = $deviceName !== null && trim($deviceName) !== ''
            ? trim($deviceName)
            : self::DEFAULT_DEVICE;

        $user->tokens()->where('name', $resolvedDevice)->delete();

        $token = $user->createToken(
            $resolvedDevice,
            ['*'],
            now()->addHours(self::TOKEN_TTL_HOURS)
        )->plainTextToken;

        $this->auditLogs->log($user->id, 'API_LOGIN_SUCCESS', $resolvedDevice, $ip);

        return $token;
    }

    public function revokeMobileToken(?UserAccount $user, string $ip): void
    {
        if (!$user || !$user->currentAccessToken()) {
            return;
        }

        $user->currentAccessToken()->delete();

        $this->auditLogs->log($user->id, 'API_LOGOUT', 'SANCTUM', $ip);
    }

    public function recordWebLogin(UserAccount $user, string $ip): void
    {
        $this->auditLogs->log($user->id, 'LOGIN_SUCCESS', 'WEB', $ip);
    }

    public function recordWebLogout(?UserAccount $user, string $ip): void
    {
        if (!$user) {
            return;
        }

        $this->auditLogs->log($user->id, 'LOGOUT', 'WEB', $ip);
    }

    private function isRateLimited(string $throttleKey, string $ip, string $channel): bool
    {
        return RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)
            || $this->failedAttempts->countRecent($ip, $channel, self::WINDOW_MINUTES) >= self::MAX_ATTEMPTS;
    }

    private function remainingMinutes(string $throttleKey): int
    {
        $seconds = RateLimiter::availableIn($throttleKey);

        return $seconds > 0 ? (int) ceil($seconds / 60) : self::WINDOW_MINUTES;
    }

    private function hasValidCredentials(?UserAccount $user, string $password): bool
    {
        return $user !== null
            && $user->isActive()
            && is_string($user->password_hash)
            && Hash::check($password, $user->password_hash);
    }

    private function registerFailure(
        string $throttleKey,
        string $ip,
        string $channel,
        string $loginInput,
        ?UserAccount $user
    ): void {
        RateLimiter::hit($throttleKey, self::WINDOW_MINUTES * 60);
        $this->failedAttempts->register($ip, $channel, Str::limit($loginInput, 100, ''));

        if ($user) {
            $this->auditLogs->log(
                $user->id,
                str_starts_with($channel, 'api') ? 'API_LOGIN_FAILED' : 'LOGIN_FAILED',
                str_starts_with($channel, 'api') ? 'SANCTUM' : 'WEB',
                $ip
            );
        }
    }

    private function findUserByIdentifier(string $identifier): ?UserAccount
    {
        $trimmed = trim($identifier);
        $cleanDigits = preg_replace('/\D+/', '', $trimmed);

        $nationality = null;
        if (preg_match('/^([VE])[\s\-]*\d+$/i', $trimmed, $matches)) {
            $nationality = strtoupper($matches[1]);
        }

        return UserAccount::query()
            ->with(['profile', 'roles'])
            ->where(function ($query) use ($trimmed, $cleanDigits, $nationality) {
                if ($nationality !== null && $cleanDigits !== '') {
                    $query->whereHas('profile', function ($q) use ($nationality, $cleanDigits) {
                        $q->where('id_type', $nationality)
                            ->where('id_number', $cleanDigits);
                    });

                    return;
                }

                $query->where('email', $trimmed)
                    ->orWhere('username', $trimmed);

                if ($cleanDigits !== '') {
                    $query->orWhere('username', $cleanDigits)
                        ->orWhereHas('profile', function ($q) use ($cleanDigits) {
                            $q->where('id_number', $cleanDigits);
                        });
                }
            })
            ->first();
    }
}