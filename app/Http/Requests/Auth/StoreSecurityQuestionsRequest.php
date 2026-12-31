<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;

class StoreSecurityQuestionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Si existe la tabla security_question, validamos que el ID exista.
        // Si no existe, solo validamos que sea entero distinto.
        $questionRule = Schema::hasTable('security_question')
            ? ['required', 'integer', 'exists:security_question,id', 'distinct']
            : ['required', 'integer', 'distinct'];

        return [
            'answers'               => ['required', 'array', 'size:2'],
            'answers.*.question_id' => $questionRule,
            'answers.*.answer'      => ['required', 'string', 'min:2', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'answers.required'               => 'Debes responder 2 preguntas de seguridad.',
            'answers.array'                  => 'Las respuestas deben enviarse como una lista.',
            'answers.size'                   => 'Debes responder exactamente 2 preguntas de seguridad.',
            'answers.*.question_id.required' => 'Cada respuesta debe incluir el identificador de la pregunta.',
            'answers.*.question_id.integer'  => 'El identificador de la pregunta debe ser un número entero.',
            'answers.*.question_id.exists'   => 'La pregunta seleccionada no existe en el catálogo.',
            'answers.*.question_id.distinct' => 'No puedes seleccionar la misma pregunta dos veces.',
            'answers.*.answer.required'      => 'Debes escribir una respuesta para cada pregunta.',
            'answers.*.answer.min'           => 'La respuesta debe tener al menos 2 caracteres.',
            'answers.*.answer.max'           => 'La respuesta no puede superar los 255 caracteres.',
        ];
    }
}