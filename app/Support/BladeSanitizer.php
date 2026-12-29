<?php

namespace App\Support;

class BladeSanitizer
{
    /**
     * Sanitiza un string para mostrar en Blade.
     * - Elimina scripts, etiquetas HTML
     * - Normaliza espacios
     * - Mantiene tildes y ñ
     */
    public static function clean(?string $value, int $maxLength = 0): string
    {
        if ($value === null) {
            return '';
        }

        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/<\s*(script|style)\b[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $value) ?? '';
        $value = strip_tags($value);
        $value = str_replace(['<', '>'], '', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';
        $value = trim($value);

        if ($maxLength > 0 && mb_strlen($value) > $maxLength) {
            $value = mb_substr($value, 0, $maxLength) . '…';
        }

        return $value;
    }
}