<?php

namespace App\Exceptions;

class NotFoundException extends ApiException
{
    public function __construct(string $message = 'Recurso no encontrado.')
    {
        parent::__construct($message, 404, [], 'NOT_FOUND');
    }
}