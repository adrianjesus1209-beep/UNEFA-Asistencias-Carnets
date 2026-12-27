<?php

namespace App\Services\Auth;

use App\DAO\Contracts\AuditLogDAOInterface;
use App\DAO\Contracts\CareerDAOInterface;
use App\DAO\Contracts\ProfileDAOInterface;
use App\DAO\Contracts\RoleDAOInterface;
use App\DAO\Contracts\UserAccountDAOInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class RegisterService
{
    public function __construct(
        private readonly UserAccountDAOInterface $userDAO,
        private readonly ProfileDAOInterface $profileDAO,
        private readonly CareerDAOInterface $careerDAO,
        private readonly RoleDAOInterface $roleDAO,
        private readonly AuditLogDAOInterface $auditLogDAO,
    ) {}

    /**
     * Registra un estudiante en 1er semestre con el rol Student.
     *
     * @throws ValidationException si la carrera no existe
     * @throws \RuntimeException si falla la transacción o el rol Student no existe
     */
    public function register(array $data, Request $request): array
    {
        $career = $this->resolveCareer($data['carrera'] ?? null);

        if (!$career) {
            throw ValidationException::withMessages([
                'carrera' => 'La carrera seleccionada no existe en el sistema.',
            ]);
        }

        $nameParts = explode(' ', (string) ($data['nombres'] ?? ''), 2);
        $lastParts = explode(' ', (string) ($data['apellidos'] ?? ''), 2);

        $firstName      = mb_substr($nameParts[0] ?? '', 0, 50);
        $middleName     = isset($nameParts[1]) ? mb_substr($nameParts[1], 0, 50) : null;
        $lastName       = mb_substr($lastParts[0] ?? '', 0, 50);
        $secondLastName = isset($lastParts[1]) ? mb_substr($lastParts[1], 0, 50) : null;

        $nationality    = (string) ($data['nacionalidad'] ?? 'V');
        $identityNumber = (string) ($data['cedula'] ?? '');
        $email          = (string) ($data['email'] ?? '');
        $password       = (string) ($data['password'] ?? '');
        $phone          = (string) ($data['telefono'] ?? '');
        $address        = (string) ($data['direccion'] ?? '');
        $municipality   = (string) ($data['municipio'] ?? '');
        $state          = (string) ($data['estado'] ?? '');
        $campus         = (string) ($data['sede'] ?? '');
        $level          = (string) ($data['nivel'] ?? '');
        $shift          = (string) ($data['turno'] ?? '');
        $condition      = (string) ($data['condicion'] ?? '');
        $average        = (string) ($data['promedio'] ?? '');

        $user = DB::transaction(function () use (
            $career,
            $identityNumber,
            $nationality,
            $firstName,
            $middleName,
            $lastName,
            $secondLastName,
            $email,
            $password,
            $phone,
            $address,
            $municipality,
            $state,
            $campus,
            $level,
            $shift,
            $condition,
            $average
        ) {
            $profilePayload = [
                'career_id'            => (int) $career->id,
                'id_number'            => $identityNumber,
                'id_type'              => $nationality,
                'first_name'           => $firstName,
                'middle_name'          => $middleName,
                'last_name'            => $lastName,
                'second_last_name'     => $secondLastName,
                'current_semester'     => 1,
                'has_dragged_subjects' => 0,
                'address'              => $address,
                'phone'                => $phone,
                'job_title'            => 'Estudiante',
                'profile_picture'      => null,
            ];

            // Columnas opcionales que solo se agregan si existen en la tabla
            $optionalProfile = [
                'municipio'  => $municipality,
                'estado'     => $state,
                'sede'       => $campus,
                'nivel'      => $level,
                'turno'      => $shift,
                'condicion'  => $condition,
                'promedio'   => is_numeric($average) ? (float) $average : null,
            ];

            foreach ($optionalProfile as $col => $val) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('profile', $col)) {
                    $profilePayload[$col] = $val;
                }
            }

            $profile = $this->profileDAO->create($profilePayload);

            $user = $this->userDAO->create([
                'profile_id'    => $profile->id,
                'username'      => $identityNumber,
                'email'         => $email,
                'password_hash' => Hash::make($password),
                'qr_token'      => 'UNEFA-QR-' . $nationality . $identityNumber . '-' . bin2hex(random_bytes(4)),
                'status'        => 'Approved',
            ]);

            $studentRoleId = $this->roleDAO->findRoleIdByName('Student');
            if (!$studentRoleId) {
                throw new \RuntimeException('El rol Student no existe en system_role.');
            }

            $this->roleDAO->assignRoleToUser((int) $user->id, (int) $studentRoleId, true);

            return $user;
        });

        $this->auditLogDAO->log(
            (int) $user->id,
            'user.registered',
            'Registro público de estudiante cédula ' . $nationality . '-' . $identityNumber
                . ' | Carrera ID ' . $career->id . ' | Semestre 1 | Sin período ni materias inscritas',
            $request->ip()
        );

        return [
            'user'             => $user,
            'career'           => $career,
            'role'             => 'Student',
            'current_semester' => 1,
        ];
    }

    private function resolveCareer($careerInput): ?object
    {
        if (is_numeric($careerInput)) {
            return $this->careerDAO->findById((int) $careerInput);
        }

        if (is_string($careerInput) && trim($careerInput) !== '') {
            $careerId = $this->careerDAO->findIdByCodeOrName($careerInput);
            if ($careerId) {
                return $this->careerDAO->findById((int) $careerId);
            }
        }

        return null;
    }
}