<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AlertBruteForce extends Command
{
    protected $signature = 'security:alert-bruteforce';
    protected $description = 'Detecta intentos de fuerza bruta y envía alertas';

    public function handle(): int
    {
        // 1) IPs con ≥ 10 intentos fallidos en los últimos 5 minutos
        $suspiciousIps = DB::table('failed_attempt')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->groupBy('ip_address')
            ->havingRaw('COUNT(*) >= 10')
            ->select('ip_address', DB::raw('COUNT(*) as total'))
            ->get();

        foreach ($suspiciousIps as $row) {
            Log::warning('BRUTE_FORCE_IP_DETECTED', [
                'ip' => $row->ip_address,
                'attempts' => $row->total,
                'window' => '5min',
            ]);

            // Enviar alerta (email, Slack, etc.)
            // Mail::raw("IP {$row->ip_address} con {$row->total} intentos fallidos en 5 min", ...);
        }

        // 2) Cuentas con ≥ 3 intentos fallidos en los últimos 5 minutos
        $suspiciousAccounts = DB::table('failed_attempt')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->groupBy('login_input')
            ->havingRaw('COUNT(*) >= 3')
            ->select('login_input', DB::raw('COUNT(*) as total'))
            ->get();

        foreach ($suspiciousAccounts as $row) {
            Log::warning('BRUTE_FORCE_ACCOUNT_DETECTED', [
                'login' => $row->login_input,
                'attempts' => $row->total,
                'window' => '5min',
            ]);
        }

        $this->info("Alertas procesadas: {$suspiciousIps->count()} IPs, {$suspiciousAccounts->count()} cuentas.");

        return self::SUCCESS;
    }
}