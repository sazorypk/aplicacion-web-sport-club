<?php

namespace App\Services;

use App\Models\AccountDeletionRequest;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Datos del dashboard web, con la misma estructura que el dashboard de la app móvil:
 * indicadores, comparativo del mes, series de los últimos meses, membresías por plan,
 * últimos registros y alertas de la regla de negocio.
 */
class DashboardData
{
    /** Días antes del vencimiento en que una membresía activa pasa a "Por vencer". */
    public const DAYS_BEFORE_EXPIRATION_ALERT = 7;

    /** Días que una membresía puede seguir pendiente antes de la alerta de pago. */
    public const MAX_PENDING_DAYS = 3;

    /** Meses que se muestran en los gráficos. */
    public const CHART_MONTHS = 6;

    private const SHORT_MONTHS = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

    /**
     * Dashboard del administrador: indicadores y gráficos de todo el club.
     *
     * @return array<string, mixed>
     */
    public function forMaster(): array
    {
        $months = $this->lastMonths();
        $memberships = Membership::query()
            ->where('created_at', '>=', $months->first()['start'])
            ->get(['id', 'status', 'created_at']);
        $payments = Payment::query()
            ->where('status', 'paid')
            ->where('paid_at', '>=', $months->first()['start'])
            ->get(['amount', 'paid_at']);
        $membershipsByMonth = $this->membershipsByMonth($memberships, $months);
        $revenueByMonth = $this->revenueByMonth($payments, $months);

        return [
            'metrics' => [
                ['label' => 'Socios', 'value' => User::where('role', '!=', 'master')->whereNull('anonymized_at')->count(), 'format' => 'number', 'tone' => 'info'],
                ['label' => 'Membresías activas', 'value' => Membership::where('status', 'active')->count(), 'format' => 'number', 'tone' => 'success'],
                ['label' => 'Pendientes de pago', 'value' => Membership::where('status', 'pending')->count(), 'format' => 'number', 'tone' => 'warning'],
                ['label' => 'Planes activos', 'value' => Plan::where('is_active', true)->count(), 'format' => 'number', 'tone' => 'indigo'],
                ['label' => 'Sedes activas', 'value' => Sede::where('is_active', true)->count(), 'format' => 'number', 'tone' => 'teal'],
                ['label' => 'Ingresos totales', 'value' => (float) Payment::where('status', 'paid')->sum('amount'), 'format' => 'money', 'tone' => 'success'],
                ['label' => 'Solicitudes de privacidad', 'value' => AccountDeletionRequest::where('status', 'pending')->count(), 'format' => 'number', 'tone' => 'danger'],
            ],
            'comparison' => $this->comparison($months, $membershipsByMonth, $revenueByMonth),
            'months' => $months->pluck('label')->all(),
            'membershipsByMonth' => array_values($membershipsByMonth),
            'revenueByMonth' => array_values($revenueByMonth),
            'byPlan' => $this->membershipsByPlan(Membership::query()),
            'latest' => $this->latest(Membership::query()),
            'alerts' => $this->alertCount(Membership::query()),
        ];
    }

    /**
     * Dashboard del miembro: solo su información.
     *
     * @return array<string, mixed>
     */
    public function forMember(User $user): array
    {
        $months = $this->lastMonths();
        $ownMemberships = fn (): Builder => Membership::query()->where('user_id', $user->id);
        $ownPayments = fn (): Builder => Payment::query()
            ->where('status', 'paid')
            ->whereHas('membership', fn (Builder $query) => $query->where('user_id', $user->id));

        $currentMembership = $ownMemberships()
            ->with(['plan:id,name', 'sede:id,name'])
            ->whereIn('status', ['active', 'pending'])
            ->latest()
            ->first();
        $revenueByMonth = $this->revenueByMonth(
            $ownPayments()->where('paid_at', '>=', $months->first()['start'])->get(['amount', 'paid_at']),
            $months,
        );

        return [
            'metrics' => [
                ['label' => 'Membresía actual', 'value' => $currentMembership ? $currentMembership->plan->name : 'Sin membresía', 'format' => 'text', 'tone' => $currentMembership?->status === 'active' ? 'success' : 'warning'],
                ['label' => 'Mis membresías', 'value' => $ownMemberships()->count(), 'format' => 'number', 'tone' => 'info'],
                ['label' => 'Total pagado', 'value' => (float) $ownPayments()->sum('amount'), 'format' => 'money', 'tone' => 'success'],
                ['label' => 'Planes disponibles', 'value' => Plan::where('is_active', true)->count(), 'format' => 'number', 'tone' => 'indigo'],
                ['label' => 'Sedes disponibles', 'value' => Sede::where('is_active', true)->count(), 'format' => 'number', 'tone' => 'teal'],
            ],
            'currentMembership' => $currentMembership ? [
                'plan' => $currentMembership->plan->name,
                'sede' => $currentMembership->sede->name,
                'status' => $this->computedStatus($currentMembership),
                'end_date' => $currentMembership->end_date?->format('d/m/Y'),
            ] : null,
            'months' => $months->pluck('label')->all(),
            'revenueByMonth' => array_values($revenueByMonth),
            'latest' => $this->latest($ownMemberships()),
            'alerts' => $this->alertCount($ownMemberships()),
        ];
    }

    /**
     * Estado calculado con la regla de negocio: por vencer, vencida o pago pendiente.
     *
     * @return array{key: string, label: string, tone: string}
     */
    public function computedStatus(Membership $membership): array
    {
        $today = Carbon::today();

        if ($membership->status === 'active' && $membership->end_date) {
            if ($membership->end_date->lt($today)) {
                return ['key' => 'expired', 'label' => 'Vencida', 'tone' => 'danger'];
            }

            if ($today->diffInDays($membership->end_date) <= self::DAYS_BEFORE_EXPIRATION_ALERT) {
                return ['key' => 'expiring', 'label' => 'Por vencer', 'tone' => 'warning'];
            }
        }

        if ($membership->status === 'pending' && $membership->created_at?->copy()->startOfDay()->diffInDays($today) > self::MAX_PENDING_DAYS) {
            return ['key' => 'payment_due', 'label' => 'Pago pendiente', 'tone' => 'warning'];
        }

        return match ($membership->status) {
            'active' => ['key' => 'active', 'label' => 'Activa', 'tone' => 'success'],
            'pending' => ['key' => 'pending', 'label' => 'Pendiente', 'tone' => 'warning'],
            'cancelled' => ['key' => 'cancelled', 'label' => 'Cancelada', 'tone' => 'secondary'],
            default => ['key' => $membership->status, 'label' => ucfirst($membership->status), 'tone' => 'secondary'],
        };
    }

    /**
     * Los últimos meses, del más antiguo al actual.
     *
     * @return Collection<int, array{key: string, label: string, start: Carbon}>
     */
    private function lastMonths(): Collection
    {
        $current = Carbon::now()->startOfMonth();

        return collect(range(self::CHART_MONTHS - 1, 0))->map(function (int $monthsAgo) use ($current): array {
            $start = $current->copy()->subMonthsNoOverflow($monthsAgo);

            return ['key' => $start->format('Y-m'), 'label' => self::SHORT_MONTHS[$start->month - 1], 'start' => $start];
        });
    }

    /**
     * @param  Collection<int, Membership>  $memberships
     * @param  Collection<int, array{key: string, label: string, start: Carbon}>  $months
     * @return array<string, array{new: int, active: int, cancelled: int}>
     */
    private function membershipsByMonth(Collection $memberships, Collection $months): array
    {
        $result = $months->mapWithKeys(fn (array $month): array => [$month['key'] => ['new' => 0, 'active' => 0, 'cancelled' => 0]])->all();

        foreach ($memberships as $membership) {
            $key = $membership->created_at->format('Y-m');

            if (isset($result[$key])) {
                $result[$key]['new']++;

                if (isset($result[$key][$membership->status])) {
                    $result[$key][$membership->status]++;
                }
            }
        }

        return $result;
    }

    /**
     * @param  Collection<int, Payment>  $payments
     * @param  Collection<int, array{key: string, label: string, start: Carbon}>  $months
     * @return array<string, float>
     */
    private function revenueByMonth(Collection $payments, Collection $months): array
    {
        $result = $months->mapWithKeys(fn (array $month): array => [$month['key'] => 0.0])->all();

        foreach ($payments as $payment) {
            $key = $payment->paid_at?->format('Y-m');

            if ($key !== null && isset($result[$key])) {
                $result[$key] += (float) $payment->amount;
            }
        }

        return $result;
    }

    /**
     * @param  Collection<int, array{key: string, label: string, start: Carbon}>  $months
     * @param  array<string, array{new: int, active: int, cancelled: int}>  $membershipsByMonth
     * @param  array<string, float>  $revenueByMonth
     * @return array<int, array{label: string, value: float|int, format: string, change: string}>
     */
    private function comparison(Collection $months, array $membershipsByMonth, array $revenueByMonth): array
    {
        $current = $months->last()['key'];
        $previous = $months->get($months->count() - 2)['key'];

        return [
            [
                'label' => 'Membresías nuevas este mes',
                'value' => $membershipsByMonth[$current]['new'],
                'format' => 'number',
                'change' => $this->change($membershipsByMonth[$current]['new'], $membershipsByMonth[$previous]['new']),
            ],
            [
                'label' => 'Ingresos este mes',
                'value' => $revenueByMonth[$current],
                'format' => 'money',
                'change' => $this->change($revenueByMonth[$current], $revenueByMonth[$previous]),
            ],
        ];
    }

    private function change(float|int $current, float|int $previous): string
    {
        if ($previous == 0) {
            return $current == 0 ? 'Sin datos del mes anterior' : 'Nuevo frente al mes anterior';
        }

        $percentage = round(($current - $previous) / $previous * 100);

        return ($percentage >= 0 ? '+' : '').$percentage.'% frente al mes anterior';
    }

    /**
     * @return array<int, array{label: string, value: int}>
     */
    private function membershipsByPlan(Builder $memberships): array
    {
        $counts = $memberships->selectRaw('plan_id, count(*) as total')->groupBy('plan_id')->pluck('total', 'plan_id');
        $names = Plan::whereIn('id', $counts->keys())->pluck('name', 'id');

        return $counts->map(fn (int|string $total, int|string $planId): array => [
            'label' => $names[$planId] ?? 'Plan',
            'value' => (int) $total,
        ])->values()->all();
    }

    /**
     * @return array<int, array{id: int, plan: string, member: string, sede: string, created_at: string, status: array{key: string, label: string, tone: string}}>
     */
    private function latest(Builder $memberships): array
    {
        return $memberships
            ->with(['plan:id,name', 'sede:id,name', 'user:id,name,anonymized_at'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Membership $membership): array => [
                'id' => $membership->id,
                'plan' => $membership->plan->name,
                'member' => $membership->user?->anonymized_at ? 'Cuenta anonimizada' : ($membership->user?->name ?? '—'),
                'sede' => $membership->sede->name,
                'created_at' => $membership->created_at->format('d/m/Y'),
                'status' => $this->computedStatus($membership),
            ])
            ->all();
    }

    private function alertCount(Builder $memberships): int
    {
        return $memberships
            ->whereIn('status', ['active', 'pending'])
            ->get(['id', 'status', 'end_date', 'created_at'])
            ->filter(fn (Membership $membership): bool => in_array($this->computedStatus($membership)['key'], ['expired', 'expiring', 'payment_due'], true))
            ->count();
    }
}
