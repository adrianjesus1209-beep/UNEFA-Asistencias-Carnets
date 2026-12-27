<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Auth\RegisterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function __construct(
        private readonly RegisterService $registerService,
    ) {}

    public function __invoke(RegisterRequest $request): JsonResponse|RedirectResponse
    {
        $wantsJson = $request->expectsJson() || $request->is('api/*');

        try {
            $result = $this->registerService->register($request->validated(), $request);
        } catch (ValidationException $e) {
            return $this->handleValidationException($e, $request, $wantsJson);
        } catch (\Throwable $e) {
            report($e);

            $errorMsg = 'No se pudo completar el registro en el servidor.';

            if ($wantsJson) {
                return response()->json([
                    'ok'      => false,
                    'message' => $errorMsg,
                ], 500);
            }

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['registro' => $errorMsg]);
        }

        $successMessage = 'Cuenta registrada y aprobada como Estudiante en 1er semestre. Aún no tienes período ni materias inscritas.';

        if ($wantsJson) {
            return response()->json([
                'ok'               => true,
                'role'             => $result['role'],
                'current_semester' => $result['current_semester'],
                'career'           => [
                    'id'          => (int) $result['career']->id,
                    'career_name' => $result['career']->career_name,
                ],
                'message'          => $successMessage,
                'user'             => [
                    'id'       => (int) $result['user']->id,
                    'username' => $result['user']->username,
                    'email'    => $result['user']->email,
                    'status'   => $result['user']->status,
                ],
            ], 201);
        }

        return redirect()
            ->route('registro')
            ->with('registro_guardado', $successMessage);
    }

    private function handleValidationException(
        ValidationException $e,
        Request $request,
        bool $wantsJson
    ): JsonResponse|RedirectResponse {
        if ($wantsJson) {
            $firstError = collect($e->errors())->flatten()->first()
                ?? 'Completa todos los campos para crear tu cuenta.';

            return response()->json([
                'ok'      => false,
                'message' => $firstError,
                'errors'  => $e->errors(),
            ], 422);
        }

        return back()
            ->withInput($request->except(['password', 'password_confirmation']))
            ->withErrors($e->errors());
    }
}