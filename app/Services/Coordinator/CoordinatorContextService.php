<?php

namespace App\Services\Coordinator;

use App\DAO\Contracts\CareerDAOInterface;
use App\DAO\Contracts\RoleDAOInterface;
use App\Support\AuthMessages;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CoordinatorContextService
{
    public function __construct(
        private readonly CareerDAOInterface $careerDAO,
        private readonly RoleDAOInterface $roleDAO,
    ) {}

    public function assignedCareersForUser(object $user): Collection
    {
        $userId = (int) $user->id;
        $careers = $this->careerDAO->all()->filter(
            fn ($career) => (int) $this->careerDAO->coordinatorOf((int) $career->id) === $userId
        );

        if ($careers->isEmpty() && Schema::hasTable('career_coordinator')) {
            $column = Schema::hasColumn('career_coordinator', 'coordinator_id')
                ? 'coordinator_id'
                : 'user_id';

            $ids = DB::table('career_coordinator')
                ->where($column, $userId)
                ->pluck('career_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (!empty($ids)) {
                $careers = $this->careerDAO->all()->filter(
                    fn ($career) => in_array((int) $career->id, $ids, true)
                );
            }
        }

        return $careers->values();
    }

    public function resolveRequestedCareerId($request): ?int
    {
        $val = $request->input('career_id') ?? $request->query('career_id');
        return is_numeric($val) && (int) $val > 0 ? (int) $val : null;
    }

    public function ensureCoordinator($user, ?int $requestedCareerId = null): object
    {
        abort_if($user === null, 403, AuthMessages::unauthenticated());

        $primaryRole = strtolower(trim((string) $this->roleDAO->primaryRoleName((int) $user->id)));
        $hasCoordinatorRole = $user->roles()
            ->wherePivot('is_active', 1)
            ->whereIn('role_name', ['Academic Coordinator', 'Coordinator'])
            ->exists();

        abort_if(
            !in_array($primaryRole, ['academic coordinator', 'coordinator'], true) && !$hasCoordinatorRole,
            403,
            AuthMessages::unauthorizedDashboard()
        );

        $assignedCareers = $this->assignedCareersForUser($user);
        abort_if($assignedCareers->isEmpty(), 403, AuthMessages::noAssignedCareer());

        if ($requestedCareerId !== null && $requestedCareerId > 0) {
            $matched = $assignedCareers->first(fn ($c) => (int) $c->id === $requestedCareerId);
            abort_if($matched === null, 403, AuthMessages::unauthorizedCareer());
            return $matched;
        }

        return $assignedCareers->first();
    }

    public function careerIds(object $user): array
    {
        return $this->assignedCareersForUser($user)
            ->map(fn ($c) => (int) $c->id)
            ->all();
    }
}