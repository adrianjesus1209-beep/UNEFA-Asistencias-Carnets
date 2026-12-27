<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class StoreProfilePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.required' => 'Debes seleccionar una imagen para tu foto de perfil.',
            'photo.image'    => 'El archivo seleccionado debe ser una imagen válida.',
            'photo.mimes'    => 'Solo se permiten imágenes en formato JPG, JPEG, PNG o WEBP.',
            'photo.max'      => 'La imagen no debe superar los 4 MB.',
        ];
    }
}