<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\MembershipResource;
use App\Models\AccountDeletionRequest;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Return key summary indicators for the mobile dashboard based on user role.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role === 'master') {
            return response()->json([
                'role' => 'master',
                'metrics' => [
                    'total_members' => User::where('role', '!=', 'master')->whereNull('anonymized_at')->count(),
                    'active_memberships' => Membership::where('status', 'active')->count(),
                    'pending_memberships' => Membership::where('status', 'pending')->count(),
                    'active_plans' => Plan::where('is_active', true)->count(),
                    'active_sedes' => Sede::where('is_active', true)->count(),
                    'total_simulated_revenue' => (float) Payment::where('status', 'paid')->sum('amount'),
                    'pending_privacy_requests' => AccountDeletionRequest::where('status', 'pending')->count(),
                ],
            ]);
        }

        $currentMembership = Membership::with(['plan', 'sede'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['active', 'pending'])
            ->latest()
            ->first();

        $totalPaid = (float) Payment::whereHas('membership', fn ($query) => $query->where('user_id', $user->id))
            ->where('status', 'paid')
            ->sum('amount');

        return response()->json([
            'role' => $user->role,
            'metrics' => [
                'has_active_membership' => $currentMembership?->status === 'active',
                'memberships_count' => $user->memberships()->count(),
                'total_paid' => $totalPaid,
                'active_plans_available' => Plan::where('is_active', true)->count(),
                'active_sedes_available' => Sede::where('is_active', true)->count(),
            ],
            'current_membership' => $currentMembership ? MembershipResource::make($currentMembership) : null,
        ]);
    }
}
