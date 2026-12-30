<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SanitizeOutputs
{
    private const SKIP_FIELDS = [
        'token', 'token_type', 'plainTextToken', 'qr_token', 'qr_resumen',
        'password', 'password_hash', 'photo_url', 'profile_picture', 'url',
        'avatarSvg', 'avatar', 'created_at', 'updated_at', 'synced_at',
        'recorded_at', 'expires_at', 'credential_issued_at',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);

            if (is_array($data)) {
                $response->setData($this->sanitizeArray($data));
            }
        }

        return $response;
    }

    private function sanitizeArray(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->shouldSkip($key)) {
                $result[$key] = $value;
                continue;
            }

            if (is_array($value)) {
                $result[$key] = $this->sanitizeArray($value);
                continue;
            }

            if (is_string($value)) {
                $result[$key] = $this->sanitizeString($value);
                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }

    private function shouldSkip(string $key): bool
    {
        $lower = strtolower($key);

        if (in_array($lower, self::SKIP_FIELDS, true)) {
            return true;
        }

        if (str_contains($lower, 'url')
            || str_contains($lower, 'token')
            || str_contains($lower, 'base64')
            || str_contains($lower, 'svg')
            || str_contains($lower, 'qr')) {
            return true;
        }

        return false;
    }

    private function sanitizeString(string $value): string
    {
        if (preg_match('#^https?://#i', $value)) {
            return $value;
        }
        if (preg_match('#^[A-Za-z0-9+/=]{20,}$#', $value)) {
            return $value;
        }
        if (str_starts_with($value, 'data:')) {
            return $value;
        }

        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/<\s*(script|style)\b[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $value) ?? '';
        $value = strip_tags($value);
        $value = str_replace(['<', '>'], '', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return trim($value);
    }
}