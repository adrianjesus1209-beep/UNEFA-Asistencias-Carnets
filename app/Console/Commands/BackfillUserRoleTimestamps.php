<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BackfillUserRoleTimestamps extends Command
{
    protected $signature = 'user-role:backfill-timestamps';
    protected $description = 'Rellena created_at y updated_at en user_role para registros existentes';

    public function handle(): int
    {
        if (!Schema::hasTable('user_role') || !Schema::hasColumn('user_role', 'created_at')) {
            $this->error('La tabla user_role no tiene created_at. Ejecuta primero la migración.');
            return self::FAILURE;
        }

        // 1) Si el usuario tiene profile.created_at, úsalo como base
        $updated = 0;

        $rows = DB::table('user_role')
            ->whereNull('created_at')
            ->orderBy('user_id')
            ->orderBy('id')
            ->get();

        $perUserCounter = [];

        foreach ($rows as $row) {
            $userId = (int) $row->user_id;
            $perUserCounter[$userId] = ($perUserCounter[$userId] ?? 0) + 1;

            // Intentar usar profile.created_at del usuario como fecha base
            $profileCreatedAt = null;
            if (Schema::hasTable('profile') && Schema::hasColumn('profile', 'created_at')) {
                $profileId = DB::table('user_account')->where('id', $userId)->value('profile_id');
                if ($profileId) {
                    $profileCreatedAt = DB::table('profile')->where('id', $profileId)->value('created_at');
                }
            }

            $base = $profileCreatedAt
                ? \Carbon\Carbon::parse($profileCreatedAt)
                : \Carbon\Carbon::now();

            // Cada rol del usuario se registra con 1 día de diferencia
            $createdAt = $base->copy()->addDays($perUserCounter[$userId] - 1);

            DB::table('user_role')
                ->where('id', $row->id)
                ->update([
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

            $updated++;
        }

        $this->info("Registros actualizados: {$updated}");
        return self::SUCCESS;
    }
}