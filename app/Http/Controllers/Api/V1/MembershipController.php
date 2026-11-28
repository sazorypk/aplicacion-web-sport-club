<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMembershipRequest;
use App\Http\Requests\Api\V1\UpdateMembershipRequest;
use App\Http\Resources\Api\V1\MembershipResource;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MembershipController extends Controller
{
    /**
     * List memberships with role scoping, filters, and pagination.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Membership::class);

        $user = $request->user();
        $perPage = min(max($request->integer('per_page', 10), 1), 50);

        $memberships = Membership::query()
            ->with(['user', 'plan', 'sede', 'payments'])
            ->when($user->role !== 'master', fn ($query) => $query->where('user_id', $user->id))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('plan_id'), fn ($query) => $query->where('plan_id', $request->integer('plan_id')))
            ->when($request->filled('sede_id'), fn ($query) => $query->where('sede_id', $request->integer('sede_id')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->string('from')->toString()))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('created_at', '<=', $request->string('to')->toString()))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->whereHas('plan', fn ($planQuery) => $planQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('sede', fn ($sedeQuery) => $sedeQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return MembershipResource::collection($memberships);
    }

    /**
     * Show a single membership.
     */
    public function show(Membership $membership): MembershipResource
    {
        Gate::authorize('view', $membership);

        $membership->load(['user', 'plan', 'sede', 'payments']);

        return MembershipResource::make($membership);
    }

    /**
     * Create a pending membership enforcing single active/pending rule.
     */
    public function store(StoreMembershipRequest $request): JsonResponse
    {
        Gate::authorize('create', Membership::class);

        $data = $request->validated();
        $plan = Plan::whereKey($data['plan_id'])->where('is_active', true)->firstOrFail();
        $sede = Sede::whereKey($data['sede_id'])->where('is_active', true)->firstOrFail();

        $membership = DB::transaction(function () use ($request, $plan, $sede, $data): ?Membership {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            if ($user->memberships()->whereIn('status', ['pending', 'active'])->exists()) {
                return null;
            }

            return Membership::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'sede_id' => $sede->id,
                'disciplines' => $plan->includes_all_disciplines ? null : ($data['disciplines'] ?? null),
                'price_at_signup' => $plan->price,
                'status' => 'pending',
            ]);
        });

        if (! $membership) {
            throw ValidationException::withMessages([
                'plan_id' => ['Ya tienes una membresía pendiente o activa.'],
            ]);
        }

        $membership->load(['plan', 'sede']);

        return MembershipResource::make($membership)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update membership disciplines, sede, or status (master only for status changes).
     */
    public function update(UpdateMembershipRequest $request, Membership $membership): MembershipResource
    {
        Gate::authorize('update', $membership);

        $data = $request->validated();

        if (array_key_exists('status', $data) && $request->user()->role !== 'master') {
            abort(403, 'Solo un administrador puede cambiar el estado manualmente.');
        }

        if (array_key_exists('disciplines', $data)) {
            $membership->loadMissing('plan');
            if ($membership->plan?->includes_all_disciplines) {
                throw ValidationException::withMessages([
                    'disciplines' => ['Este plan ya incluye todas las disciplinas.'],
                ]);
            }
        }

        $membership->update($data);

        return MembershipResource::make($membership->fresh(['user', 'plan', 'sede', 'payments']));
    }

    /**
     * Cancel or delete a membership.
     */
    public function destroy(Membership $membership): JsonResponse
    {
        Gate::authorize('delete', $membership);

        if ($membership->payments()->exists()) {
            $membership->update(['status' => 'cancelled']);

            return response()->json([
                'message' => 'Membresía cancelada (se conservan los pagos asociados).',
            ]);
        }

        $membership->delete();

        return response()->json([
            'message' => 'Membresía eliminada correctamente.',
        ]);
    }
}
