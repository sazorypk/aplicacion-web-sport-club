<?php

namespace App\Policies;

use App\Models\Membership;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->anonymized_at;
    }

    public function view(User $user, Payment $payment): bool
    {
        if ($user->anonymized_at) {
            return false;
        }

        if ($user->role === 'master') {
            return true;
        }

        return $payment->membership?->user_id === $user->id;
    }

    public function create(User $user, Membership $membership): bool
    {
        if ($user->anonymized_at) {
            return false;
        }

        return $user->role === 'master' || $membership->user_id === $user->id;
    }

    public function update(User $user, Payment $payment): bool
    {
        return $user->role === 'master' && ! $user->anonymized_at;
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $user->role === 'master' && ! $user->anonymized_at;
    }
}
