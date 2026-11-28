<?php

namespace App\Policies;

use App\Models\Plan;
use App\Models\User;

class PlanPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->anonymized_at;
    }

    public function view(User $user, Plan $plan): bool
    {
        return ! $user->anonymized_at;
    }

    public function create(User $user): bool
    {
        return $user->role === 'master' && ! $user->anonymized_at;
    }

    public function update(User $user, Plan $plan): bool
    {
        return $user->role === 'master' && ! $user->anonymized_at;
    }

    public function delete(User $user, Plan $plan): bool
    {
        return $user->role === 'master' && ! $user->anonymized_at;
    }
}
