<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class CarnetFormatterService
{
    private const SPANISH_MONTHS = [
        1  => 'ENERO',
        2  => 'FEBRERO',
        3  => 'MARZO',
        4  => 'ABRIL',
        5  => 'MAYO',
        6  => 'JUNIO',
        7  => 'JULIO',
        8  => 'AGOSTO',
        9  => 'SEPTIEMBRE',
        10 => 'OCTUBRE',
        11 => 'NOVIEMBRE',
        12 => 'DICIEMBRE',
    ];

    public static function buildCarnetPayload(
        $account,
        string $roleName = 'Student',
        $issuedAt = null,
        $expiresAt = null,
        ?string $credentialNumber = null,
        ?string $activeRoleSlug = null
    ): array {
        $profile = $account?->profile;

        $fullName = trim(implode(' ', array_filter([
            $profile?->first_name ?? null,
            $profile?->middle_name ?? null,
            $profile?->last_name ?? null,
            $profile?->second_last_name ?? null,
        ])));

        if ($fullName === '') {
            $fullName = (string) ($profile?->full_name ?? $account?->name ?? $account?->username ?? 'USUARIO UNEFA');
        }

        $idType = strtoupper(trim((string) ($profile?->id_type ?? 'V')));
        $rawCedula = trim((string) ($profile?->id_number ?? $profile?->cedula ?? ''));
        $cedula = $rawCedula !== ''
            ? (str_contains($rawCedula, '-') ? strtoupper($rawCedula) : "{$idType}-{$rawCedula}")
            : 'N/A';

        $photoPath = $profile?->profile_picture ?? ($account?->photo_path ?? null);
        $photoUrl = null;
        $photoDiskPath = null;

        if (is_string($photoPath) && $photoPath !== '') {
            if (preg_match('#^https?://#i', $photoPath)) {
                $photoUrl = $photoPath;
            } else {
                $normalized = ltrim(preg_replace('#^/?storage/#', '', $photoPath), '/');
                $photoUrl = asset('storage/' . $normalized);
                if (Storage::disk('public')->exists($normalized)) {
                    $photoDiskPath = Storage::disk('public')->path($normalized);
                }
            }
        }

        // === Todos los roles activos del usuario, ordenados por fecha de registro ===
        $allRoles = [];
        if ($account && method_exists($account, 'roles')) {
            $rolesCollection = $account->roles()
                ->wherePivot('is_active', 1)
                ->orderBy('user_role.created_at', 'asc')
                ->get();

            $allRoles = $rolesCollection->map(function ($r) {
                return self::resolveRoleLabel((string) ($r->role_name ?? 'Student'));
            })->values()->all();
        }

        // Rol principal = el primero que se registró
        $primaryRoleLabel = $allRoles[0] ?? self::resolveRoleLabel($roleName);

        // Rol activo = el que se pasó (o el principal si no se pasó)
        $activeRoleLabel = $primaryRoleLabel;
        if (is_string($activeRoleSlug) && trim($activeRoleSlug) !== '') {
            $normalizedSlug = strtolower(trim($activeRoleSlug));
            foreach ($allRoles as $candidate) {
                if (self::slugifyRole($candidate) === $normalizedSlug) {
                    $activeRoleLabel = $candidate;
                    break;
                }
            }
        }

        $issuedDate = $issuedAt ? Carbon::parse($issuedAt) : now();
        $expirationDate = $expiresAt
            ? Carbon::parse($expiresAt)
            : now()->copy()->addMonths(6);

        $expirationLabel = self::formatDayMonthYear($expirationDate);
        $issuedLabel = self::formatDayMonthYear($issuedDate);

        $code = trim((string) ($credentialNumber ?: ($account?->qr_token ?? '')));
        if ($code === '') {
            $code = 'UNEFA-' . str_pad((string) ($account?->id ?? 0), 6, '0', STR_PAD_LEFT);
        }

        // URL pública HTML para escáneres externos
        $baseUrl = rtrim((string) config('app.url', ''), '/');
        if ($baseUrl === '') {
            $baseUrl = rtrim(url('/'), '/');
        }
        $qrUrl = $baseUrl
            . '/carnet/scan/' . urlencode($code)
            . '?role=' . urlencode(self::slugifyRole($activeRoleLabel));

        return [
            'id'                => (int) ($account?->id ?? 0),
            'role_raw'          => $roleName,
            'role_label'        => $activeRoleLabel,
            'primary_role'      => $primaryRoleLabel,
            'active_role'       => $activeRoleLabel,
            'all_roles'         => $allRoles,
            'full_name'         => mb_strtoupper($fullName, 'UTF-8'),
            'display_name'      => self::formatCarnetName($fullName),
            'cedula'            => $cedula,
            'photo_path'        => $photoPath,
            'photo_url'         => $photoUrl,
            'photo_disk_path'   => $photoDiskPath,
            'credential_number' => $code,
            'qr_token'          => $code,
            'qr_url'            => $qrUrl,
            'issued_at'         => $issuedDate->toDateString(),
            'issued_label'      => $issuedLabel,
            'expires_at'        => $expirationDate->toDateString(),
            'expiration_label'  => $expirationLabel,
        ];
    }

    public static function resolveRoleLabel(string $roleName): string
    {
        $normalized = mb_strtolower(trim($roleName), 'UTF-8');

        if (str_contains($normalized, 'director') || str_contains($normalized, 'super admin')) {
            return 'DIRECTOR';
        }
        if (str_contains($normalized, 'coordinad') || str_contains($normalized, 'coordinator')) {
            return 'COORDINADOR';
        }
        if (
            str_contains($normalized, 'profesor') ||
            str_contains($normalized, 'docente') ||
            str_contains($normalized, 'teacher')
        ) {
            return 'DOCENTE';
        }

        return 'ESTUDIANTE';
    }

    public static function slugifyRole(string $roleLabel): string
    {
        $map = [
            'COORDINADOR' => 'coordinador',
            'DIRECTOR'    => 'director',
            'DOCENTE'     => 'profesor',
            'ESTUDIANTE'  => 'estudiante',
        ];

        return $map[strtoupper(trim($roleLabel))] ?? strtolower(trim($roleLabel));
    }

    public static function formatDayMonthYear(Carbon $date): string
    {
        $day = (int) $date->day;
        $monthName = self::SPANISH_MONTHS[(int) $date->month] ?? '';
        $year = (int) $date->year;

        return trim("{$day} DE {$monthName} DE {$year}");
    }

    public static function formatCarnetName(string $fullName): string
    {
        $clean = preg_replace('/\s+/', ' ', trim($fullName)) ?? '';
        if ($clean === '') {
            return 'USUARIO UNEFA';
        }

        $parts = explode(' ', $clean);
        $upper = array_map(fn ($p) => mb_strtoupper($p, 'UTF-8'), $parts);

        if (count($upper) === 1) {
            return $upper[0];
        }
        if (count($upper) === 2) {
            return "{$upper[1]}, {$upper[0]}";
        }
        if (count($upper) === 3) {
            $last2Initial = mb_substr($upper[2], 0, 1, 'UTF-8');
            return "{$upper[1]} {$last2Initial}., {$upper[0]}";
        }

        $middleInitial = mb_substr($upper[1], 0, 1, 'UTF-8');
        $last2Initial = mb_substr($upper[3], 0, 1, 'UTF-8');
        return "{$upper[2]} {$last2Initial}., {$upper[0]} {$middleInitial}.";
    }
}