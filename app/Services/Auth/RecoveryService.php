<?php

namespace App\Services\Auth;

use App\DAO\Contracts\UserAccountDAOInterface;
use App\Services\AuthService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class RecoveryService
{
    public function __construct(
        private readonly UserAccountDAOInterface $userAccountDAO,
        private readonly AuthService $authService,
    ) {}

    /**
     * Normaliza los inputs de cédula a [idType, idNumber].
     */
    public function parseCedulaInputs(array $data): array
    {
        $rawCedula = trim((string) ($data['cedula'] ?? ''));
        $idType    = strtoupper(trim((string) ($data['id_type'] ?? 'V')));
        $idNumber  = preg_replace('/\D+/', '', (string) ($data['id_number'] ?? ''));

        if ($rawCedula !== '') {
            if (preg_match('/^([VEve])[-\s]?(\d+)$/', $rawCedula, $m)) {
                $idType   = strtoupper($m[1]);
                $idNumber = $m[2];
            } else {
                $digits = preg_replace('/\D+/', '', $rawCedula);
                if ($digits !== '') {
                    $idNumber = $digits;
                }
            }
        }

        if (! in_array($idType, ['V', 'E'], true)) {
            $idType = 'V';
        }

        return [$idType, (string) $idNumber];
    }

    /**
     * Busca el user_account+profile por cédula. Retorna null si no existe.
     */
    public function findUserByCedula(string $idType, string $idNumber): ?object
    {
        if (! Schema::hasTable('user_account') || ! Schema::hasTable('profile')) {
            return null;
        }

        $query = DB::table('user_account as ua')
            ->join('profile as p', 'p.id', '=', 'ua.profile_id')
            ->select([
                'ua.id',
                'ua.username',
                'ua.email',
                'p.id_type',
                'p.id_number',
                'p.first_name',
                'p.last_name',
            ])
            ->where('p.id_number', $idNumber);

        if (Schema::hasColumn('profile', 'id_type')) {
            $row = (clone $query)->whereRaw('UPPER(p.id_type) = ?', [$idType])->first();
            if ($row) {
                return $row;
            }
        }

        return $query->first();
    }

    /**
     * Devuelve los nombres de rol del usuario.
     */
    public function getUserRoles(int $userId): array
    {
        $roles = [];

        try {
            if (Schema::hasTable('user_role') && Schema::hasTable('system_role')) {
                $rows = DB::table('user_role as ur')
                    ->join('system_role as sr', 'sr.id', '=', 'ur.role_id')
                    ->where('ur.user_id', $userId)
                    ->pluck('sr.role_name')
                    ->map(fn ($r) => (string) $r)
                    ->all();
                $roles = array_merge($roles, $rows);
            }

            if (Schema::hasTable('user_role') && Schema::hasTable('role')) {
                $rows = DB::table('user_role as ur')
                    ->join('role as r', 'r.id', '=', 'ur.role_id')
                    ->where('ur.user_id', $userId)
                    ->pluck('r.role_name')
                    ->map(fn ($r) => (string) $r)
                    ->all();
                $roles = array_merge($roles, $rows);
            }
        } catch (\Throwable) {
        }

        return array_values(array_unique(array_filter($roles, fn ($r) => trim($r) !== '')));
    }

    /**
     * ¿El usuario tiene rol Director / Super Admin?
     */
    public function hasDirectorRole(array $roles): bool
    {
        foreach ($roles as $role) {
            $norm = mb_strtolower(trim($role));
            if (str_contains($norm, 'director') || str_contains($norm, 'super admin')) {
                return true;
            }
        }
        return false;
    }

    /**
     * Devuelve las preguntas de seguridad configuradas del usuario.
     */
    public function getSecurityQuestionsForUser(int $userId): array
    {
        $defaultCatalog = [
            1 => '¿Cuál es el nombre de tu primera mascota?',
            2 => '¿Cuál es tu ciudad de nacimiento?',
            3 => '¿Cuál es el segundo nombre de tu madre?',
            4 => '¿Cuál fue tu primer colegio o escuela?',
            5 => '¿Cuál es tu comida favorita?',
        ];

        try {
            if (Schema::hasTable('user_security_answer')) {
                $query = DB::table('user_security_answer as usa')
                    ->where('usa.user_id', $userId);

                if (Schema::hasTable('security_question')) {
                    $query->leftJoin('security_question as sq', 'sq.id', '=', 'usa.question_id')
                        ->select('usa.question_id', 'sq.question_text');
                } else {
                    $query->select('usa.question_id');
                }

                $rows = $query->orderBy('usa.question_id')->get();

                if ($rows->count() > 0) {
                    return $rows->map(function ($row) use ($defaultCatalog) {
                        $qid   = (int) ($row->question_id ?? 0);
                        $qText = (string) ($row->question_text ?? ($defaultCatalog[$qid] ?? 'Pregunta de seguridad'));
                        return [
                            'question_id'   => $qid,
                            'question_text' => $qText,
                        ];
                    })->values()->all();
                }
            }

            if (Schema::hasTable('user_security_questions')) {
                $rows = DB::table('user_security_questions')
                    ->where('user_id', $userId)
                    ->get();

                if ($rows->count() > 0) {
                    return $rows->map(function ($row) use ($defaultCatalog) {
                        $qid   = (int) ($row->question_id ?? $row->id ?? 0);
                        $qText = (string) ($row->question_text ?? ($defaultCatalog[$qid] ?? 'Pregunta de seguridad'));
                        return [
                            'question_id'   => $qid,
                            'question_text' => $qText,
                        ];
                    })->values()->all();
                }
            }
        } catch (\Throwable) {
        }

        return [];
    }

    /**
     * Verifica las respuestas de seguridad contra la BD.
     */
    public function verifySecurityAnswers(int $userId, array $submittedAnswers): bool
    {
        try {
            $storedMap = [];

            if (Schema::hasTable('user_security_answer')) {
                $rows = DB::table('user_security_answer')
                    ->where('user_id', $userId)
                    ->get();

                foreach ($rows as $r) {
                    $qid  = (int) ($r->question_id ?? 0);
                    $hash = (string) ($r->answer_hash ?? '');
                    if ($qid > 0 && $hash !== '') {
                        $storedMap[$qid] = $hash;
                    }
                }
            }

            if (count($storedMap) < 2 && Schema::hasTable('user_security_questions')) {
                $rows = DB::table('user_security_questions')
                    ->where('user_id', $userId)
                    ->get();

                foreach ($rows as $r) {
                    $qid  = (int) ($r->question_id ?? $r->id ?? 0);
                    $hash = (string) ($r->answer_hash ?? $r->answer ?? '');
                    if ($qid > 0 && $hash !== '') {
                        $storedMap[$qid] = $hash;
                    }
                }
            }

            if (count($storedMap) < 2) {
                return false;
            }

            $submittedMap = [];
            foreach ($submittedAnswers as $item) {
                $qid = (int) ($item['question_id'] ?? 0);
                $submittedMap[$qid] = mb_strtolower(trim((string) ($item['answer'] ?? '')));
            }

            if (count($submittedMap) < 2) {
                return false;
            }

            foreach ($submittedMap as $qid => $submittedNorm) {
                $storedHashOrAnswer = $storedMap[$qid] ?? '';
                if ($storedHashOrAnswer === '' || $submittedNorm === '') {
                    return false;
                }

                $isBcrypt = str_starts_with($storedHashOrAnswer, '$2y$')
                    || str_starts_with($storedHashOrAnswer, '$2a$');
                $matches = $isBcrypt
                    ? Hash::check($submittedNorm, $storedHashOrAnswer)
                    : (mb_strtolower(trim($storedHashOrAnswer)) === $submittedNorm);

                if (! $matches) {
                    return false;
                }
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Actualiza la contraseña del usuario.
     */
    public function updatePassword(int $userId, string $plainPassword): bool
    {
        return (bool) $this->userAccountDAO->updatePassword(
            $userId,
            Hash::make($plainPassword)
        );
    }

    /**
     * Genera y persiste el código de Director (180 días).
     *
     * @return array{code:string, expires_at:string}
     */
    public function generateDirectorCode(int $userId): array
    {
        $generated = $this->authService->generateAndStoreDirectorCode($userId);

        return [
            'code'       => (string) $generated['code'],
            'expires_at' => (string) $generated['expires_at'],
        ];
    }

    /**
     * Inserta un registro en audit_log.
     */
    public function logAudit(int $userId, string $action, string $detail, string $ip): void
    {
        try {
            if (Schema::hasTable('audit_log')) {
                DB::table('audit_log')->insert([
                    'user_id'    => $userId,
                    'action'     => $action,
                    'detail'     => $detail,
                    'ip_address' => $ip,
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable) {
        }
    }
}