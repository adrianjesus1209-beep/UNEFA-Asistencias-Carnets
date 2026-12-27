<?php

namespace App\Http\Requests\Director;

use App\Services\Director\DirectorDashboardService;
use Illuminate\Foundation\Http\FormRequest;

class AuditLogsRequest extends FormRequest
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
            'action'   => ['nullable', 'string', 'max:100'],
            'search'   => ['nullable', 'string', 'max:150'],
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ];
    }
}