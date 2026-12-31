<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RecoveryVerifyAnswersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_type'               => ['nullable', 'string', 'in:V,E,v,e'],
            'id_number'             => ['nullable', 'string', 'max:20'],
            'cedula'                => ['nullable', 'string', 'max:25'],
            'answers'               => ['required', 'array', 'min:2'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.answer'      => ['required', 'string', 'min:1', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'answers.required'               => 'Debes responder al menos dos preguntas de seguridad.',
            'answers.array'                  => 'Las respuestas deben enviarse como una lista.',
            'answers.min'                    => 'Debes responder al menos dos preguntas de seguridad.',
            'answers.*.question_id.required' => 'Cada respuesta debe incluir el identificador de la pregunta.',
            'answers.*.question_id.integer'  => 'El identificador de la pregunta debe ser un número entero.',
            'answers.*.answer.required'      => 'Debes escribir una respuesta para cada pregunta.',
            'answers.*.answer.min'           => 'La respuesta no puede estar vacía.',
            'answers.*.answer.max'           => 'La respuesta no puede superar los 255 caracteres.',
        ];
    }
}