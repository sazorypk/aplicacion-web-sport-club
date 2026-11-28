<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePlanRequest;
use App\Http\Requests\Api\V1\UpdatePlanRequest;
use App\Http\Resources\Api\V1\PlanResource;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PlanController extends Controller
{
    /**
     * List plans with optional filters and pagination.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Plan::class);

        $perPage = min(max($request->integer('per_page', 10), 1), 50);

        $plans = Plan::query()
            ->withCount('memberships')
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('min_price'), fn ($query) => $query->where('price', '>=', $request->float('min_price')))
            ->when($request->filled('max_price'), fn ($query) => $query->where('price', '<=', $request->float('max_price')))
            ->orderBy('price')
            ->paginate($perPage)
            ->withQueryString();

        return PlanResource::collection($plans);
    }

    /**
     * Show a single plan.
     */
    public function show(Plan $plan): PlanResource
    {
        Gate::authorize('view', $plan);

        $plan->loadCount('memberships');

        return PlanResource::make($plan);
    }

    /**
     * Create a new plan (master role only).
     */
    public function store(StorePlanRequest $request): JsonResponse
    {
        Gate::authorize('create', Plan::class);

        $data = $request->validated();
        $data['discipline_limit'] = $data['discipline_limit'] ?? 1;
        $data['is_active'] = $request->boolean('is_active', true);
        $data['includes_all_disciplines'] = $request->boolean('includes_all_disciplines', false);

        $plan = Plan::create($data);

        return PlanResource::make($plan)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update an existing plan (master role only).
     */
    public function update(UpdatePlanRequest $request, Plan $plan): PlanResource
    {
        Gate::authorize('update', $plan);

        $data = $request->validated();
        if (array_key_exists('discipline_limit', $data) && $data['discipline_limit'] === null) {
            $data['discipline_limit'] = $plan->discipline_limit;
        }

        $plan->update($data);

        return PlanResource::make($plan->fresh());
    }

    /**
     * Delete a plan if it has no associated memberships (master role only).
     */
    public function destroy(Plan $plan): JsonResponse
    {
        Gate::authorize('delete', $plan);

        if ($plan->memberships()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un plan que ya tiene membresías asociadas.',
            ], 422);
        }

        $plan->delete();

        return response()->json([
            'message' => 'Plan eliminado correctamente.',
        ]);
    }
}
