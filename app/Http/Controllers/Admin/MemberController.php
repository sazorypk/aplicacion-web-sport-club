<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\User;
use App\Services\DashboardData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MemberController extends Controller
{
    /**
     * Filtros de estado del listado de miembros (clave en la URL => etiqueta y tono del chip).
     *
     * @var array<string, array{label: string, tone: string}>
     */
    public const STATUS_FILTERS = [
        'activa' => ['label' => 'Activa', 'tone' => 'success'],
        'por-vencer' => ['label' => 'Por vencer', 'tone' => 'warning'],
        'vencida' => ['label' => 'Vencida', 'tone' => 'danger'],
        'pendiente' => ['label' => 'Pendiente', 'tone' => 'warning'],
        'cancelada' => ['label' => 'Cancelada', 'tone' => 'secondary'],
        'sin-membresia' => ['label' => 'Sin membresía', 'tone' => 'info'],
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('buscar', ''));
        $status = array_key_exists((string) $request->query('estado'), self::STATUS_FILTERS) ? (string) $request->query('estado') : null;

        $baseQuery = fn (): Builder => User::query()->when($search !== '', fn (Builder $query) => $this->applySearch($query, $search));

        $members = $baseQuery()
            ->when($status, fn (Builder $query) => $this->applyStatusFilter($query, $status))
            ->with(['memberships' => fn ($query) => $query->latest(), 'memberships.plan', 'memberships.sede'])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $counts = ['todos' => $baseQuery()->count()];
        foreach (array_keys(self::STATUS_FILTERS) as $key) {
            $counts[$key] = $this->applyStatusFilter($baseQuery(), $key)->count();
        }

        return view('admin.members.index', [
            'members' => $members,
            'search' => $search,
            'status' => $status,
            'counts' => $counts,
            'statusFilters' => self::STATUS_FILTERS,
        ]);
    }

    /**
     * Busca por nombre, usuario, correo, cédula o teléfono.
     */
    private function applySearch(Builder $query, string $search): Builder
    {
        $term = '%'.$search.'%';

        return $query->where(fn (Builder $query) => $query
            ->where('name', 'like', $term)
            ->orWhere('username', 'like', $term)
            ->orWhere('email', 'like', $term)
            ->orWhere('cedula', 'like', $term)
            ->orWhere('phone', 'like', $term));
    }

    /**
     * Miembros con al menos una membresía en el estado elegido (misma regla de negocio del dashboard).
     */
    private function applyStatusFilter(Builder $query, string $status): Builder
    {
        if ($status === 'sin-membresia') {
            return $query->whereDoesntHave('memberships');
        }

        $today = Carbon::today();
        $alertLimit = $today->copy()->addDays(DashboardData::DAYS_BEFORE_EXPIRATION_ALERT);

        return $query->whereHas('memberships', fn (Builder $membership) => match ($status) {
            'activa' => $membership->where('status', 'active')
                ->where(fn (Builder $date) => $date->whereNull('end_date')->orWhereDate('end_date', '>', $alertLimit)),
            'por-vencer' => $membership->where('status', 'active')
                ->whereDate('end_date', '>=', $today)->whereDate('end_date', '<=', $alertLimit),
            'vencida' => $membership->where('status', 'active')->whereDate('end_date', '<', $today),
            'pendiente' => $membership->where('status', 'pending'),
            default => $membership->where('status', 'cancelled'),
        });
    }

    public function cancelMembership(Membership $membership): RedirectResponse
    {
        $cancelled = Membership::query()
            ->whereKey($membership->getKey())
            ->whereIn('status', ['pending', 'active'])
            ->update(['status' => 'cancelled']);

        if (! $cancelled) {
            return back()->with('error', 'Esta membresía ya no se puede cancelar.');
        }

        return back()->with('success', 'La membresía se canceló correctamente.');
    }

    public function destroyMembership(Membership $membership): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($membership): bool {
            $membership = Membership::whereKey($membership->getKey())->lockForUpdate()->firstOrFail();

            if ($membership->status !== 'cancelled') {
                return false;
            }

            $membership->payments()->delete();
            $membership->delete();

            return true;
        });

        if (! $deleted) {
            return back()->with('error', 'Cancela la membresía antes de eliminarla.');
        }

        return back()->with('success', 'La membresía y sus pagos asociados se eliminaron.');
    }

    public function destroy(User $member): RedirectResponse
    {
        if ($member->role === 'master') {
            return back()->with('error', 'No se pueden eliminar cuentas maestras desde esta sección.');
        }

        $deleted = DB::transaction(function () use ($member): bool {
            $member = User::whereKey($member->getKey())->lockForUpdate()->firstOrFail();

            if ($member->memberships()->exists()) {
                return false;
            }

            $member->delete();

            return true;
        });

        if (! $deleted) {
            return back()->with('error', 'Elimina todas las membresías del usuario antes de eliminar su cuenta.');
        }

        return back()->with('success', 'El usuario se eliminó correctamente.');
    }
}
