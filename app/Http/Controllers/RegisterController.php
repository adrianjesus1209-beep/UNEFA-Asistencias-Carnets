<?php

namespace App\Http\Controllers;

use App\DAO\Contracts\AuditLogDAOInterface;
use App\DAO\Contracts\CareerDAOInterface;
use App\DAO\Contracts\ProfileDAOInterface;
use App\DAO\Contracts\RoleDAOInterface;
use App\DAO\Contracts\UserAccountDAOInterface;
use App\Http\Requests\RegisterRequest;
use App\Services\SecurityTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function __construct(
        private readonly UserAccountDAOInterface $userDAO,
        private readonly ProfileDAOInterface $profileDAO,
        private readonly CareerDAOInterface $careerDAO,
        private readonly RoleDAOInterface $roleDAO,
        private readonly AuditLogDAOInterface $auditLogDAO,
        private readonly SecurityTokenService $securityTokens,
    ) {}

    public function __invoke(RegisterRequest $request): RedirectResponse
    {
        // 1) Datos ya validados y sanitizados por RegisterRequest
        $data = $request->validated();

        $cedula       = $data['cedula'];
        $nacionalidad = $data['nacionalidad'];
        $telefono     = $data['telefono'];
        $nombres      = $data['nombres'];
        $apellidos    = $data['apellidos'];
        $email        = $data['email'];
        $password     = $data['password'];
        $carrera      = $data['carrera'];
        $municipio    = $data['municipio'];
        $direccion    = $data['direccion'];
        $estado       = $data['estado'];
        $sede         = $data['sede'];
        $nivel        = $data['nivel'];
        $turno        = $data['turno'];
        $condicion    = $data['condicion'];
        $promedio     = $data['promedio'];

        // 2) Resolver carrera (vía DAO)
        $careerId = $this->careerDAO->findIdByCodeOrName($carrera)
            ?? $this->careerDAO->firstId();

        if (!$careerId) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['carrera' => 'No hay carreras registradas en el sistema.']);
        }

        // 3) Separar nombres y apellidos
        $pNombres   = explode(' ', (string) $nombres, 2);
        $pApellidos = explode(' ', (string) $apellidos, 2);

        $firstName      = mb_substr($pNombres[0] ?? '', 0, 50);
        $middleName     = isset($pNombres[1]) ? mb_substr($pNombres[1], 0, 50) : null;
        $lastName       = mb_substr($pApellidos[0] ?? '', 0, 50);
        $secondLastName = isset($pApellidos[1]) ? mb_substr($pApellidos[1], 0, 50) : null;

        // 4) Dirección compuesta
        $address = mb_substr(
            trim("{$direccion}, {$municipio}, {$estado}, {$sede} | Nivel: {$nivel} | Carrera: {$carrera} | Turno: {$turno} | Modalidad: {$condicion} | Promedio: {$promedio}"),
            0,
            255
        );

        // 5) Transacción: Profile + UserAccount + UserRole + SecurityToken
        try {
            $user = DB::transaction(function () use (
                $cedula, $nacionalidad, $telefono,
                $firstName, $middleName, $lastName, $secondLastName,
                $email, $password, $careerId, $address
            ) {
                $profile = $this->profileDAO->create([
                    'career_id'            => $careerId,
                    'id_number'            => $cedula,
                    'id_type'              => $nacionalidad,
                    'first_name'           => $firstName,
                    'middle_name'          => $middleName,
                    'last_name'            => $lastName,
                    'second_last_name'     => $secondLastName,
                    'current_semester'     => 1,
                    'has_dragged_subjects' => false,
                    'address'              => $address,
                    'phone'                => mb_substr($telefono, 0, 20),
                    'profile_picture'      => null,
                ]);

                $user = $this->userDAO->create([
                    'profile_id'    => $profile->id,
                    'username'      => $cedula,
                    'email'         => $email,
                    'password_hash' => Hash::make($password),
                    'qr_token'      => 'UNEFA-QR-' . $nacionalidad . $cedula . '-' . bin2hex(random_bytes(4)),
                    'status'        => 'Pending',
                ]);

                $studentRoleId = $this->roleDAO->findRoleIdByName('Student');
                if (!$studentRoleId) {
                    throw new \RuntimeException('El rol Student no existe en system_role.');
                }

                $this->roleDAO->assignRoleToUser((int) $user->id, (int) $studentRoleId, true);

                $this->securityTokens->issue($user);

                return $user;
            });

            $this->auditLogDAO->log(
                (int) $user->id,
                'user.registered',
                'Registro de estudiante cédula ' . $nacionalidad . '-' . $cedula,
                $request->ip()
            );

        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['registro' => 'No se pudo guardar el registro: ' . $e->getMessage()]);
        }

        return redirect()
            ->route('registro')
            ->with('registro_guardado', 'Registro guardado correctamente. Su cuenta está pendiente de aprobación por la Coordinación Académica.');
    }
}