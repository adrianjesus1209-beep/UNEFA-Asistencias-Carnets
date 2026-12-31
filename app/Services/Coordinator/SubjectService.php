<?php

namespace App\Services\Coordinator;

use App\DAO\Contracts\SubjectDAOInterface;
use App\Support\Coordinator\CoordinatorMessages;
use App\Support\Sanitizer;
use Illuminate\Support\Str;

class SubjectService
{
    public function __construct(
        private readonly SubjectDAOInterface $subjectDAO,
    ) {}

    public function create(int $careerId, array $data, object $assignedCareer, int $actorId): array
    {
        if ((int) $data['semester'] === 9) {
            return ['ok' => false, 'message' => CoordinatorMessages::INTERNSHIP_SEMESTER_BLOCKED, 'status' => 422];
        }

        $cleanName = Sanitizer::clean((string) $data['name']) ?? trim((string) $data['name']);
        $semester  = (int) $data['semester'];
        $rawCode   = strtoupper(trim((string) ($data['code'] ?? '')));

        if ($rawCode === '') {
            $prefix  = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) ($assignedCareer->career_code ?? 'MAT')) ?: 'MAT', 0, 3));
            $rawCode = $prefix . '-' . $semester . rand(10, 99) . strtoupper(Str::random(2));
        }

        if ($this->subjectDAO->codeExists($rawCode)) {
            return [
                'ok'      => false,
                'message' => sprintf(CoordinatorMessages::SUBJECT_CODE_EXISTS, $rawCode),
                'status'  => 422,
            ];
        }

        $newId = $this->subjectDAO->create([
            'career_id'     => $careerId,
            'subject_code'  => $rawCode,
            'subject_name'  => $cleanName,
            'semester'      => $semester,
            'credit_units'  => (int) ($data['credit_units'] ?? 3),
            'display_order' => $this->subjectDAO->nextDisplayOrder($careerId, $semester),
        ]);

        return [
            'ok'         => true,
            'reset_form' => true,
            'message'    => sprintf(CoordinatorMessages::SUBJECT_CREATED, $cleanName, $semester),
            'data'       => [
                'id'           => (string) $newId,
                'name'         => $cleanName,
                'code'         => $rawCode,
                'semester'     => $semester,
                'credit_units' => (int) ($data['credit_units'] ?? 3),
            ],
            'status'     => 201,
        ];
    }
}