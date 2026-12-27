<?php

namespace App\DAO\Contracts;

interface VerificationCodeDAOInterface
{
    /**
     * Marca como usados todos los códigos activos del usuario para un tipo.
     */
    public function invalidateActiveCodes(int $userId, string $codeType): void;

    /**
     * Crea un nuevo código de verificación.
     */
    public function createCode(
        int $userId,
        string $code,
        string $codeType,
        \DateTimeInterface $expiresAt
    ): void;

    /**
     * Busca un código activo (no usado) que coincida con el valor dado.
     * Bloquea la fila para evitar race conditions.
     */
    public function findActiveCodeByValue(
        int $userId,
        string $codeType,
        string $codeValue
    ): ?object;

    /**
     * Busca el código activo más reciente que ya esté vencido.
     */
    public function findExpiredActiveCode(int $userId, string $codeType): ?object;

    /**
     * Marca un código como usado por su ID.
     */
    public function markCodeAsUsed(int $codeId): void;

    /**
     * Marca como usados todos los códigos activos vencidos del usuario.
     */
    public function markExpiredActiveCodesAsUsed(int $userId, string $codeType): void;
}