<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\StoreSecurityQuestionsRequest;
use App\Services\Auth\SecurityQuestionService;
use App\Support\SecurityQuestionMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SecurityQuestionController extends Controller
{
    public function __construct(
        private readonly SecurityQuestionService $securityQuestionService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $result = $this->securityQuestionService->getQuestionsForUser($userId);

        return response()->json([
            'ok'                     => true,
            'has_security_questions' => $result['has_questions'],
            'required_count'         => 2,
            'saved_count'            => $result['saved_count'],
            'saved_question_ids'     => $result['saved_question_ids'],
            'questions'              => $result['questions'],
        ]);
    }

    public function store(StoreSecurityQuestionsRequest $request): JsonResponse
    {
        $userId  = (int) $request->user()->id;
        $answers = $request->validated()['answers'];

        $saved = $this->securityQuestionService->saveAnswersForUser($userId, $answers);

        if (! $saved) {
            return response()->json([
                'ok'      => false,
                'message' => SecurityQuestionMessages::mustSelectTwoDistinct(),
            ], 422);
        }

        return response()->json([
            'ok'                     => true,
            'has_security_questions' => true,
            'message'                => SecurityQuestionMessages::savedSuccessfully(),
        ]);
    }
}