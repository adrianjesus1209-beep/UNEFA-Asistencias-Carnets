<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\RecoveryCheckCedulaRequest;
use App\Http\Requests\Auth\RecoveryDirectorCodeRequest;
use App\Http\Requests\Auth\RecoveryResetPasswordRequest;
use App\Http\Requests\Auth\RecoveryVerifyAnswersRequest;
use App\Services\Auth\RecoveryService;
use App\Support\RecoveryMessages;
use Illuminate\Http\JsonResponse;

class RecoveryController extends Controller
{
    public function __construct(
        private readonly RecoveryService $recoveryService,
    ) {}

    public function checkCedula(RecoveryCheckCedulaRequest $request): JsonResponse
    {
        [$idType, $idNumber] = $this->recoveryService->parseCedulaInputs($request->validated());

        if ($idNumber === '') {
            return response()->json([
                'ok'      => false,
                'exists'  => false,
                'message' => RecoveryMessages::invalidCedula(),
            ], 422);
        }

        $userRow = $this->recoveryService->findUserByCedula($idType, $idNumber);

        if (! $userRow) {
            return response()->json([
                'ok'      => false,
                'exists'  => false,
                'message' => RecoveryMessages::cedulaNotFound($idType, $idNumber),
            ], 404);
        }

        $userId   = (int) $userRow->id;
        $roles    = $this->recoveryService->getUserRoles($userId);
        $isDirector = $this->recoveryService->hasDirectorRole($roles);

        $questions = $this->recoveryService->getSecurityQuestionsForUser($userId);
        $hasSecurityQuestions = count($questions) >= 2;

        $fullName = trim(
            ((string) ($userRow->first_name ?? '')) . ' ' . ((string) ($userRow->last_name ?? ''))
        );

        return response()->json([
            'ok'                       => true,
            'exists'                   => true,
            'user_id'                  => $userId,
            'id_type'                  => $userRow->id_type ?? $idType,
            'id_number'                => $userRow->id_number ?? $idNumber,
            'full_name'                => $fullName !== '' ? $fullName : ($userRow->username ?? 'Usuario'),
            'roles'                    => $roles,
            'role'                     => $roles[0] ?? null,
            'is_director'              => $isDirector,
            'has_security_questions'   => $hasSecurityQuestions,
            'security_questions_count' => count($questions),
            'questions'                => $questions,
            'message'                  => $hasSecurityQuestions
                ? RecoveryMessages::cedulaVerifiedWithQuestions()
                : RecoveryMessages::cedulaVerifiedNoQuestions(),
        ], 200);
    }

    public function verifySecurityQuestions(RecoveryVerifyAnswersRequest $request): JsonResponse
    {
        [$idType, $idNumber] = $this->recoveryService->parseCedulaInputs($request->validated());
        $userRow = $this->recoveryService->findUserByCedula($idType, $idNumber);

        if (! $userRow) {
            return response()->json([
                'ok'      => false,
                'message' => RecoveryMessages::cedulaNotRegistered(),
            ], 404);
        }

        $userId = (int) $userRow->id;
        if (! $this->recoveryService->verifySecurityAnswers($userId, $request->validated()['answers'])) {
            return response()->json([
                'ok'      => false,
                'message' => RecoveryMessages::wrongSecurityAnswers(),
            ], 422);
        }

        return response()->json([
            'ok'      => true,
            'message' => RecoveryMessages::answersVerified(),
        ], 200);
    }

    public function resetPasswordWithQuestions(RecoveryResetPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();

        [$idType, $idNumber] = $this->recoveryService->parseCedulaInputs($validated);
        $userRow = $this->recoveryService->findUserByCedula($idType, $idNumber);

        if (! $userRow) {
            return response()->json([
                'ok'      => false,
                'message' => RecoveryMessages::cedulaNotRegistered(),
            ], 404);
        }

        $userId = (int) $userRow->id;
        if (! $this->recoveryService->verifySecurityAnswers($userId, $validated['answers'])) {
            return response()->json([
                'ok'      => false,
                'message' => RecoveryMessages::wrongSecurityAnswers(),
            ], 422);
        }

        $updated = $this->recoveryService->updatePassword($userId, (string) $validated['password']);

        if (! $updated) {
            return response()->json([
                'ok'      => false,
                'message' => RecoveryMessages::passwordUpdateFailed(),
            ], 500);
        }

        $this->recoveryService->logAudit(
            $userId,
            'RECOVERY_PASSWORD_SUCCESS',
            'Recuperación de contraseña mediante preguntas de seguridad',
            (string) $request->ip()
        );

        return response()->json([
            'ok'      => true,
            'message' => RecoveryMessages::passwordUpdated(),
        ], 200);
    }

    public function recoverDirectorAccessCode(RecoveryDirectorCodeRequest $request): JsonResponse
    {
        $validated = $request->validated();

        [$idType, $idNumber] = $this->recoveryService->parseCedulaInputs($validated);
        $userRow = $this->recoveryService->findUserByCedula($idType, $idNumber);

        if (! $userRow) {
            return response()->json([
                'ok'      => false,
                'message' => RecoveryMessages::cedulaNotRegistered(),
            ], 404);
        }

        $userId = (int) $userRow->id;
        $roles  = $this->recoveryService->getUserRoles($userId);

        if (! $this->recoveryService->hasDirectorRole($roles)) {
            return response()->json([
                'ok'      => false,
                'message' => RecoveryMessages::directorOnly(),
            ], 403);
        }

        if (! $this->recoveryService->verifySecurityAnswers($userId, $validated['answers'])) {
            return response()->json([
                'ok'      => false,
                'message' => RecoveryMessages::wrongSecurityAnswers(),
            ], 422);
        }

        $generated = $this->recoveryService->generateDirectorCode($userId);

        $this->recoveryService->logAudit(
            $userId,
            'RECOVERY_DIRECTOR_CODE',
            'Recuperación de código de acceso de Director (180 días, 2FA_Login) mediante preguntas de seguridad',
            (string) $request->ip()
        );

        return response()->json([
            'ok'          => true,
            'access_code' => $generated['code'],
            'expires_at'  => $generated['expires_at'],
            'persisted'   => true,
            'message'     => RecoveryMessages::directorCodeGenerated(),
        ], 200);
    }
}