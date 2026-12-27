<?php

namespace App\DAO;

use App\DAO\Contracts\VerificationCodeDAOInterface;
use Illuminate\Support\Facades\DB;

class VerificationCodeDAO implements VerificationCodeDAOInterface
{
    public function invalidateActiveCodes(int $userId, string $codeType): void
    {
        DB::table('verification_code')
            ->where('user_id', $userId)
            ->where('code_type', $codeType)
            ->where('is_used', 0)
            ->update(['is_used' => 1]);
    }

    public function createCode(
        int $userId,
        string $code,
        string $codeType,
        \DateTimeInterface $expiresAt
    ): void {
        DB::table('verification_code')->insert([
            'user_id'    => $userId,
            'code'       => $code,
            'code_type'  => $codeType,
            'expires_at' => $expiresAt,
            'is_used'    => 0,
            'created_at' => now(),
        ]);
    }

    public function findActiveCodeByValue(
        int $userId,
        string $codeType,
        string $codeValue
    ): ?object {
        return DB::table('verification_code')
            ->where('user_id', $userId)
            ->where('code_type', $codeType)
            ->where('code', $codeValue)
            ->where('is_used', 0)
            ->lockForUpdate()
            ->first();
    }

    public function findExpiredActiveCode(int $userId, string $codeType): ?object
    {
        return DB::table('verification_code')
            ->where('user_id', $userId)
            ->where('code_type', $codeType)
            ->where('is_used', 0)
            ->where('expires_at', '<=', now())
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();
    }

    public function markCodeAsUsed(int $codeId): void
    {
        DB::table('verification_code')
            ->where('id', $codeId)
            ->update(['is_used' => 1]);
    }

    public function markExpiredActiveCodesAsUsed(int $userId, string $codeType): void
    {
        DB::table('verification_code')
            ->where('user_id', $userId)
            ->where('code_type', $codeType)
            ->where('is_used', 0)
            ->where('expires_at', '<=', now())
            ->update(['is_used' => 1]);
    }
}