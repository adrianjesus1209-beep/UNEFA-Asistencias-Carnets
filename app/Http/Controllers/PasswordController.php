<?php

namespace App\Http\Controllers;

use App\DAO\Contracts\AuditLogDAOInterface;
use App\DAO\Contracts\UserAccountDAOInterface;
use App\Http\Requests\ChangePasswordRequest;
use App\Support\AuthMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class PasswordController extends Controller
{
    // ── Rate limiting: 3 intentos fallidos, 10 minutos ────────────
    private const MAX_ATTEMPTS = 3;
    private const DECAY_SECONDS = 600; // 10 minutos

    public function __construct(
        private readonly UserAccountDAOInterface $userAccountDAO,
        private readonly AuditLogDAOInterface $auditLogs,
    ) {}

    public function update(ChangePasswordRequest $request): JsonResponse
    {
        $authUser = $request->user();
        $userId = (int) $authUser->id;
        $ip = (string) $request->ip();

        // ── Rate limiting: 3 intentos fallidos por usuario ────────
        $rateKey = 'password-change:' . $userId;

        if (RateLimiter::tooManyAttempts($rateKey, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($rateKey) / 60);

            return response()->json([
                'ok'      => false,
                'message' => AuthMessages::tooManyAttempts(max(1, $minutes)),
            ], 429);
        }

        $validated = $request->validated();

        $account = $this->userAccountDAO->findById($userId);
        if (! $account || ! Hash::check($validated['current_password'], (string) $account->password_hash)) {
            // Registrar intento fallido
            RateLimiter::hit($rateKey, self::DECAY_SECONDS);

            $this->auditLogs->log(
                $userId,
                'PASSWORD_CHANGE_FAILED',
                'Intento fallido de cambio de contraseña (contraseña actual incorrecta)',
                $ip
            );

            return response()->json([
                'ok'      => false,
                'message' => 'La contraseña actual es incorrecta.',
            ], 422);
        }

        $updated = $this->userAccountDAO->updatePassword(
            $userId,
            Hash::make($validated['password'])
        );

        if (! $updated) {
            $this->auditLogs->log(
                $userId,
                'PASSWORD_CHANGE_ERROR',
                'Error al actualizar la contraseña en la base de datos',
                $ip
            );

            return response()->json([
                'ok'      => false,
                'message' => 'No se pudo actualizar la contraseña.',
            ], 500);
        }

        // ── Éxito: limpiar rate limiter y auditar ─────────────────
        RateLimiter::clear($rateKey);

        $this->auditLogs->log(
            $userId,
            'PASSWORD_CHANGE_SUCCESS',
            'Contraseña actualizada correctamente',
            $ip
        );

        return response()->json([
            'ok'      => true,
            'message' => 'Contraseña actualizada correctamente.',
        ], 200);
    }
}