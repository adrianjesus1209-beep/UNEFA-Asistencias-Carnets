<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class SecurityQuestionService
{
    private const DEFAULT_QUESTIONS = [
        1 => '¿Cuál es el nombre de tu primera mascota?',
        2 => '¿Cuál es tu ciudad de nacimiento?',
        3 => '¿Cuál es el segundo nombre de tu madre?',
        4 => '¿Cuál fue tu primer colegio o escuela?',
        5 => '¿Cuál es tu comida favorita?',
    ];

    /**
     * Devuelve el listado de preguntas de seguridad y el estado del usuario.
     */
    public function getQuestionsForUser(int $userId): array
    {
        // 1. Catálogo de preguntas
        if (Schema::hasTable('security_question')) {
            $questions = DB::table('security_question')
                ->select('id', 'question_text')
                ->orderBy('id')
                ->get();
        } else {
            $questions = collect(self::DEFAULT_QUESTIONS)
                ->map(fn ($text, $id) => (object) ['id' => (int) $id, 'question_text' => $text])
                ->values();
        }

        // 2. Preguntas ya guardadas por el usuario
        $savedQuestionIds = [];

        if (Schema::hasTable('user_security_answer')) {
            $savedQuestionIds = DB::table('user_security_answer')
                ->where('user_id', $userId)
                ->pluck('question_id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        } elseif (Schema::hasTable('user_security_questions')) {
            $savedQuestionIds = DB::table('user_security_questions')
                ->where('user_id', $userId)
                ->pluck('question_id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }

        $savedCount = count($savedQuestionIds);

        return [
            'questions'          => $questions,
            'saved_question_ids' => $savedQuestionIds,
            'saved_count'        => $savedCount,
            'has_questions'      => $savedCount >= 2,
        ];
    }

    /**
     * Guarda las 2 preguntas de seguridad del usuario.
     * Retorna false si los IDs no son 2 distintos.
     */
    public function saveAnswersForUser(int $userId, array $answers): bool
    {
        $questionIds = collect($answers)
            ->pluck('question_id')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values();

        if ($questionIds->count() !== 2) {
            return false;
        }

        $questionTextMap = $this->resolveQuestionTexts($questionIds->all());

        DB::transaction(function () use ($userId, $answers, $questionTextMap) {
            $this->persistInUserSecurityAnswer($userId, $answers);
            $this->persistInUserSecurityQuestions($userId, $answers, $questionTextMap);
        });

        return true;
    }

    /**
     * Resuelve los textos de las preguntas desde la BD o el catálogo por defecto.
     */
    private function resolveQuestionTexts(array $questionIds): array
    {
        $questionTextMap = [];

        if (Schema::hasTable('security_question')) {
            $questionTextMap = DB::table('security_question')
                ->whereIn('id', $questionIds)
                ->pluck('question_text', 'id')
                ->map(fn ($t) => (string) $t)
                ->all();
        }

        foreach ($questionIds as $qid) {
            if (! isset($questionTextMap[$qid])) {
                $questionTextMap[$qid] = self::DEFAULT_QUESTIONS[$qid] ?? 'Pregunta de seguridad';
            }
        }

        return $questionTextMap;
    }

    /**
     * Persiste en user_security_answer (tabla principal).
     */
    private function persistInUserSecurityAnswer(int $userId, array $answers): void
    {
        if (! Schema::hasTable('user_security_answer')) {
            return;
        }

        DB::table('user_security_answer')
            ->where('user_id', $userId)
            ->delete();

        foreach ($answers as $item) {
            $qid = (int) $item['question_id'];
            $normalizedAnswer = mb_strtolower(trim((string) $item['answer']));

            DB::table('user_security_answer')->insert([
                'user_id'     => $userId,
                'question_id' => $qid,
                'answer_hash' => Hash::make($normalizedAnswer),
            ]);
        }
    }

    /**
     * Persiste en user_security_questions (tabla legacy / alternativa).
     */
    private function persistInUserSecurityQuestions(
        int $userId,
        array $answers,
        array $questionTextMap
    ): void {
        if (! Schema::hasTable('user_security_questions')) {
            return;
        }

        DB::table('user_security_questions')
            ->where('user_id', $userId)
            ->delete();

        foreach ($answers as $item) {
            $qid = (int) $item['question_id'];
            $normalizedAnswer = mb_strtolower(trim((string) $item['answer']));

            $row = [
                'user_id' => $userId,
            ];

            if (Schema::hasColumn('user_security_questions', 'question_id')) {
                $row['question_id'] = $qid;
            }
            if (Schema::hasColumn('user_security_questions', 'question_text')) {
                $row['question_text'] = $questionTextMap[$qid] ?? 'Pregunta de seguridad';
            }
            if (Schema::hasColumn('user_security_questions', 'answer_hash')) {
                $row['answer_hash'] = Hash::make($normalizedAnswer);
            } elseif (Schema::hasColumn('user_security_questions', 'answer')) {
                $row['answer'] = Hash::make($normalizedAnswer);
            }
            if (Schema::hasColumn('user_security_questions', 'created_at')) {
                $row['created_at'] = now();
            }
            if (Schema::hasColumn('user_security_questions', 'updated_at')) {
                $row['updated_at'] = now();
            }

            DB::table('user_security_questions')->insert($row);
        }
    }
}