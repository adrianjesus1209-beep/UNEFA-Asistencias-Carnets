<?php

namespace App\Support;

class SecurityQuestionMessages
{
    public static function mustSelectTwoDistinct(): string
    {
        return 'Debes seleccionar 2 preguntas de seguridad distintas.';
    }

    public static function savedSuccessfully(): string
    {
        return 'Tus 2 preguntas de seguridad fueron guardadas correctamente.';
    }
}