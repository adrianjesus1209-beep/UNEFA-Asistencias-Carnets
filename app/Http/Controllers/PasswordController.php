<?php

namespace App\Http\Controllers;

use App\DAO\Contracts\UserAccountDAOInterface;
use App\Http\Requests\ChangePasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class PasswordController extends Controller
{
    public function __construct(
        private readonly UserAccountDAOInterface $userAccountDAO
    ) {}

    public function update(ChangePasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $authUser = $request->user();

        $account = $this->userAccountDAO->findById((int) $authUser->id);
        if (! $account || ! Hash::check($validated['current_password'], (string) $account->password_hash)) {
            return response()->json([
                'message' => 'La contraseña actual es incorrecta.',
            ], 422);
        }

        $updated = $this->userAccountDAO->updatePassword(
            (int) $account->id,
            Hash::make($validated['password'])
        );

        if (! $updated) {
            return response()->json([
                'message' => 'No se pudo actualizar la contraseña.',
            ], 500);
        }

        return response()->json([
            'message' => 'Contraseña actualizada correctamente.',
        ], 200);
    }
}