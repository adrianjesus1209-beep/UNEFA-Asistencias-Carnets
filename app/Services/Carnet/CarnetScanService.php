<?php

namespace App\Services\Carnet;

use App\DAO\Contracts\ProfileDAOInterface;
use App\DAO\Contracts\RoleDAOInterface;
use App\DAO\Contracts\UserAccountDAOInterface;
use App\Services\CarnetFormatterService;

class CarnetScanService
{
    public function __construct(
        private readonly UserAccountDAOInterface $userAccountDAO,
        private readonly ProfileDAOInterface $profileDAO,
        private readonly RoleDAOInterface $roleDAO,
    ) {
    }

    public function buildCarnetForUser($account, ?string $activeRoleSlug = null): array
    {
        $activeRole = $this->resolveActiveRole($account);

        return CarnetFormatterService::buildCarnetPayload(
            $account,
            $activeRole?->role_name ?? 'Student',
            $activeRole?->credential_issued_at,
            $activeRole?->credential_expires_at,
            $activeRole?->credential_number,
            $activeRoleSlug,
        );
    }

    public function resolvePublicScanData(string $rawToken, ?string $roleSlug = null): ?array
    {
        $qrToken = $this->extractQrToken($rawToken);

        if ($qrToken === null) {
            return null;
        }

        $account = $this->userAccountDAO->findByQrToken($qrToken);

        if (!$account) {
            $account = $this->userAccountDAO->findByCredentialNumber($qrToken);
        }

        if (!$account) {
            return null;
        }

        $profile = $this->profileDAO->findById((int) ($account->profile_id ?? 0));

        $firstName      = trim((string) ($profile->first_name ?? ''));
        $middleName     = trim((string) ($profile->middle_name ?? ''));
        $lastName       = trim((string) ($profile->last_name ?? ''));
        $secondLastName = trim((string) ($profile->second_last_name ?? ''));
        $fullName       = trim(implode(' ', array_filter([$firstName, $middleName, $lastName, $secondLastName])));

        $idType    = strtoupper(trim((string) ($profile->id_type ?? 'V')));
        $rawCedula = trim((string) ($profile->id_number ?? ''));
        $cedula    = $rawCedula !== ''
            ? (str_contains($rawCedula, '-') ? strtoupper($rawCedula) : "{$idType}-{$rawCedula}")
            : 'N/A';

        $roles = $this->roleDAO->activeRolesForUser((int) $account->id);

        $allRoles = $roles->map(function ($r) {
            $label = CarnetFormatterService::resolveRoleLabel((string) ($r->role_name ?? 'Student'));
            return [
                'role_name' => (string) ($r->role_name ?? 'Student'),
                'label'     => $label,
                'slug'      => CarnetFormatterService::slugifyRole($label),
            ];
        })->values()->all();

        $primaryRole = $allRoles[0] ?? null;
        $activeRole  = $this->resolveActiveRoleFromList($allRoles, $roleSlug) ?? $primaryRole;

        return [
            'first_name'       => $firstName,
            'middle_name'      => $middleName,
            'last_name'        => $lastName,
            'second_last_name' => $secondLastName,
            'full_name'        => $fullName,
            'cedula'           => $cedula,
            'id_type'          => $idType,
            'id_number'        => $rawCedula,
            'primary_role'     => $primaryRole,
            'active_role'      => $activeRole,
            'roles'            => $allRoles,
            'issued_at'        => $roles->first()->credential_issued_at ?? null,
        ];
    }

    private function extractQrToken(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        if (preg_match('#[?&]qr_token=([^&]+)#', $raw, $m)) {
            return urldecode($m[1]);
        }

        if (preg_match('#^https?://#i', $raw)) {
            return null;
        }

        return $raw;
    }

    private function resolveActiveRole($account)
    {
        if (!$account || !method_exists($account, 'roles')) {
            return null;
        }

        $activeRoles = $account->roles()
            ->wherePivot('is_active', 1)
            ->orderBy('user_role.created_at', 'asc')
            ->get();

        return $activeRoles->first() ?? $account->roles()->first();
    }

    private function resolveActiveRoleFromList(array $allRoles, ?string $roleSlug): ?array
    {
        if (!is_string($roleSlug) || trim($roleSlug) === '') {
            return null;
        }

        $normalized = strtolower(trim($roleSlug));

        foreach ($allRoles as $r) {
            if (($r['slug'] ?? '') === $normalized
                || strtolower($r['label']) === $normalized
                || strtolower($r['role_name']) === $normalized) {
                return $r;
            }
        }

        return null;
    }
}