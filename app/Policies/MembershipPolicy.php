<?php

namespace App\Policies;

use App\Models\Membership;
use App\Models\User;

class MembershipPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->anonymized_at;
    }

    public function view(User $user, Membership $membership): bool
    {
        if ($user->anonymized_at) {
            return false;
        }

        return $user->role === 'master' || $membership->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return ! $user->anonymized_at;
    }

    public function update(User $user, Membership $membership): bool
    {
        if ($user->anonymized_at) {
            return false;
        }

        return $user->role === 'master' || $membership->user_id === $user->id;
    }

    public function delete(User $user, Membership $membership): bool
    {
        if ($user->anonymized_at) {
            return false;
        }

        return $user->role === 'master' || $membership->user_id === $user->id;
    }
}
