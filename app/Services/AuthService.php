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
    // ── Rate limiting: 3 intentos, 10 minutos ────────────────────
    private const MAX_ATTEMPTS_ACCOUNT = 3;
    private const MAX_ATTEMPTS_IP      = 10;
    private const MAX_ATTEMPTS_COMBO   = 3;
    private const WINDOW_MINUTES       = 10;
    private const DECAY_SECONDS        = 600;

    private const DEFAULT_DEVICE       = 'mobile-app';
    private const TOKEN_TTL_HOURS      = 8;      // ← 8h (antes 12h)
    private const DIRECTOR_CODE_TTL_DAYS = 180;
    private const DIRECTOR_CODE_TYPE   = '2FA_Login';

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
        #[\SensitiveParameter] string $password,
        string $ip,
        string $channel,
        #[\SensitiveParameter] ?string $directorCode = null
    ): array {
        $accountKey = $channel . ':account:' . sha1(Str::lower($loginInput));
        $ipKey      = $channel . ':ip:' . sha1($ip);
        $comboKey   = $channel . ':combo:' . sha1(Str::lower($loginInput) . '|' . $ip);

        if ($this->isRateLimited($accountKey, $ipKey, $comboKey)) {
            $minutes = max(
                $this->remainingMinutes($accountKey),
                $this->remainingMinutes($ipKey),
                $this->remainingMinutes($comboKey)
            );
            $status = str_starts_with($channel, 'api') ? 429 : 423;

            return [
                'ok'      => false,
                'status'  => $status,
                'message' => AuthMessages::tooManyAttempts($minutes),
            ];
        }

        $user = $this->findUserByIdentifier($loginInput);

        if (!$this->hasValidCredentials($user, $password)) {
            $this->registerFailure($accountKey, $ipKey, $comboKey, $ip, $channel, $loginInput, $user);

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
                $this->registerFailure($accountKey, $ipKey, $comboKey, $ip, $channel, $loginInput, $user);

                return [
                    'ok'      => false,
                    'status'  => 403,
                    'message' => $validation['message'],
                ];
            }
        }

        RateLimiter::clear($accountKey);
        RateLimiter::clear($ipKey);
        RateLimiter::clear($comboKey);
        $this->failedAttempts->clear($ip, $channel);

        return [
            'ok'   => true,
            'user' => $user,
            'role' => $activeRole,
        ];
    }

    private function isRateLimited(string $accountKey, string $ipKey, string $comboKey): bool
    {
        if (RateLimiter::tooManyAttempts($accountKey, self::MAX_ATTEMPTS_ACCOUNT)) {
            return true;
        }
        if (RateLimiter::tooManyAttempts($ipKey, self::MAX_ATTEMPTS_IP)) {
            return true;
        }
        if (RateLimiter::tooManyAttempts($comboKey, self::MAX_ATTEMPTS_COMBO)) {
            return true;
        }
        return false;
    }

    private function registerFailure(
        string $accountKey,
        string $ipKey,
        string $comboKey,
        string $ip,
        string $channel,
        string $loginInput,
        ?UserAccount $user
    ): void {
        RateLimiter::hit($accountKey, self::DECAY_SECONDS);
        RateLimiter::hit($ipKey, self::DECAY_SECONDS);
        RateLimiter::hit($comboKey, self::DECAY_SECONDS);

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

    private function remainingMinutes(string $key): int
    {
        $seconds = RateLimiter::availableIn($key);
        return $seconds > 0 ? (int) ceil($seconds / 60) : self::WINDOW_MINUTES;
    }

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

    private function validateDirectorCode(
        int $userId,
        #[\SensitiveParameter] ?string $directorCode
    ): array {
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

    /**
     * Emite token Sanctum con abilities específicas y TTL corto (solo API móvil).
     */
    public function issueMobileToken(UserAccount $user, ?string $deviceName, string $ip): string
    {
        $resolvedDevice = $deviceName !== null && trim($deviceName) !== ''
            ? trim($deviceName)
            : self::DEFAULT_DEVICE;

        $user->tokens()->where('name', $resolvedDevice)->delete();

        // ── Abilities específicas según el rol ──────────────────
        $abilities = $this->resolveMobileAbilities($user);

        $token = $user->createToken(
            $resolvedDevice,
            $abilities,
            now()->addHours(self::TOKEN_TTL_HOURS)
        )->plainTextToken;

        $this->auditLogs->log($user->id, 'API_LOGIN_SUCCESS', $resolvedDevice, $ip);

        return $token;
    }

    /**
     * Resuelve las abilities del token según el rol principal del usuario.
     *
     * @return array<int, string>
     */
    private function resolveMobileAbilities(UserAccount $user): array
    {
        $roles = $user->roles()
            ->wherePivot('is_active', 1)
            ->pluck('role_name')
            ->map(fn ($r) => (string) $r)
            ->all();

        $abilities = [];

        if (in_array('Student', $roles, true)) {
            $abilities = array_merge($abilities, ['mobile:student:read', 'mobile:student:write']);
        }
        if (in_array('Teacher', $roles, true)) {
            $abilities = array_merge($abilities, ['mobile:teacher:read', 'mobile:teacher:write']);
        }
        if (in_array('Academic Coordinator', $roles, true)) {
            $abilities = array_merge($abilities, ['mobile:coordinator:read', 'mobile:coordinator:write']);
        }
        if (in_array('Director', $roles, true) || in_array('Super Administrator', $roles, true)) {
            $abilities = array_merge($abilities, ['mobile:director:read', 'mobile:director:write']);
        }

        // Fallback: si no tiene roles conocidos, solo lectura
        if (empty($abilities)) {
            $abilities = ['mobile:read'];
        }

        return array_values(array_unique($abilities));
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

    private function hasValidCredentials(?UserAccount $user, string $password): bool
    {
        return $user !== null
            && $user->isActive()
            && is_string($user->password_hash)
            && Hash::check($password, $user->password_hash);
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