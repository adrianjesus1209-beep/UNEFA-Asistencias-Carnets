<?php

namespace App\Http\Requests\Director;

use App\Services\Director\DirectorDashboardService;
use Illuminate\Foundation\Http\FormRequest;

class StoreCarnetPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $service = app(DirectorDashboardService::class);
        $userId = $service->resolveAuthenticatedUserId($this);
        return $userId !== null && $service->hasAuthorizedDirectorRole($userId);
    }

    public function rules(): array
    {
        return [
            'photo'    => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'rotation' => ['nullable', 'integer', 'in:0,90,180,270'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.required' => 'Debe seleccionar o capturar una fotografía para el carnet.',
            'photo.image'    => 'El archivo seleccionado debe ser una imagen válida.',
            'photo.mimes'    => 'Formatos permitidos: JPG, JPEG o PNG.',
            'photo.max'      => 'La fotografía no puede superar los 5 MB.',
            'rotation.in'    => 'El ángulo de rotación debe ser 0, 90, 180 o 270 grados.',
        ];
    }
}