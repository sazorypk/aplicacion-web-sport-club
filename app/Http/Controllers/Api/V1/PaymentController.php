<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePaymentRequest;
use App\Http\Requests\Api\V1\UpdatePaymentRequest;
use App\Http\Resources\Api\V1\PaymentResource;
use App\Models\Membership;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    /**
     * List payments with role scoping, filters, and pagination.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Payment::class);

        $user = $request->user();
        $perPage = min(max($request->integer('per_page', 10), 1), 50);

        $payments = Payment::query()
            ->with(['membership.plan', 'membership.sede'])
            ->when($user->role !== 'master', function ($query) use ($user): void {
                $query->whereHas('membership', fn ($membershipQuery) => $membershipQuery->where('user_id', $user->id));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('membership_id'), fn ($query) => $query->where('membership_id', $request->integer('membership_id')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('paid_at', '>=', $request->string('from')->toString()))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('paid_at', '<=', $request->string('to')->toString()))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return PaymentResource::collection($payments);
    }

    /**
     * Show a single payment.
     */
    public function show(Payment $payment): PaymentResource
    {
        $payment->load('membership.plan', 'membership.sede');

        Gate::authorize('view', $payment);

        return PaymentResource::make($payment);
    }

    /**
     * Register a simulated payment and activate the associated pending membership.
     */
    public function store(StorePaymentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $membership = Membership::findOrFail($data['membership_id']);

        Gate::authorize('create', [Payment::class, $membership]);

        if ($membership->status !== 'pending') {
            throw ValidationException::withMessages([
                'membership_id' => ['Solo se puede registrar el pago de una membresía pendiente.'],
            ]);
        }

        $payment = DB::transaction(function () use ($membership, $data): ?Payment {
            $lockedMembership = Membership::whereKey($membership->id)->lockForUpdate()->firstOrFail();

            if ($lockedMembership->status !== 'pending') {
                return null;
            }

            $paidAt = now();
            $createdPayment = Payment::create([
                'membership_id' => $lockedMembership->id,
                'amount' => $lockedMembership->price_at_signup,
                'status' => 'paid',
                'method' => $data['method'] ?? 'simulated',
                'reference' => 'API-'.Str::upper(Str::random(12)),
                'paid_at' => $paidAt,
            ]);

            $lockedMembership->update([
                'status' => 'active',
                'start_date' => $paidAt->toDateString(),
                'end_date' => $paidAt->copy()->addMonth()->toDateString(),
            ]);

            return $createdPayment;
        });

        if (! $payment) {
            throw ValidationException::withMessages([
                'membership_id' => ['La membresía ya fue procesada.'],
            ]);
        }

        $payment->load('membership.plan', 'membership.sede');

        return PaymentResource::make($payment)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update payment status or method (master role only).
     */
    public function update(UpdatePaymentRequest $request, Payment $payment): PaymentResource
    {
        Gate::authorize('update', $payment);

        $payment->update($request->validated());

        return PaymentResource::make($payment->fresh(['membership.plan', 'membership.sede']));
    }

    /**
     * Delete a payment record (master role only).
     */
    public function destroy(Payment $payment): JsonResponse
    {
        Gate::authorize('delete', $payment);

        $payment->delete();

        return response()->json([
            'message' => 'Pago eliminado correctamente.',
        ]);
    }
}
