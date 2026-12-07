<?php

use App\Models\Membership;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Sede;
use App\Models\User;

function dashboardMembership(User $member, Plan $plan, Sede $sede, string $status, array $attributes = []): Membership
{
    return Membership::create([
        'user_id' => $member->id,
        'plan_id' => $plan->id,
        'sede_id' => $sede->id,
        'price_at_signup' => $plan->price,
        'status' => $status,
        ...$attributes,
    ]);
}

/**
 * @return array<string, mixed>
 */
function metricsByLabel(array $metrics): array
{
    return collect($metrics)->pluck('value', 'label')->all();
}

beforeEach(function (): void {
    $this->freezeTime();
    $this->basicPlan = Plan::create(['name' => 'Plan Básico', 'price' => 89900, 'is_active' => true]);
    $this->premiumPlan = Plan::create(['name' => 'Plan Premium', 'price' => 149900, 'is_active' => true]);
    $this->sede = Sede::create(['name' => 'Sede Norte']);
    $this->ana = User::factory()->create(['name' => 'Ana Socia', 'role' => 'member']);
    $this->beto = User::factory()->create(['name' => 'Beto Socio', 'role' => 'member']);

    $this->anaMembership = dashboardMembership($this->ana, $this->basicPlan, $this->sede, 'active', [
        'start_date' => now()->subDays(25),
        'end_date' => now()->addDays(5),
    ]);
    Payment::create(['membership_id' => $this->anaMembership->id, 'amount' => 89900, 'status' => 'paid', 'paid_at' => now()]);
    $this->betoMembership = dashboardMembership($this->beto, $this->premiumPlan, $this->sede, 'pending');
    Payment::create(['membership_id' => $this->betoMembership->id, 'amount' => 149900, 'status' => 'pending']);
});

it('shows the master the global indicators, charts and latest memberships of the club', function (): void {
    $master = User::factory()->create(['role' => 'master']);

    $response = $this->actingAs($master)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Indicadores del club')
        ->assertSee('Comparativo del mes')
        ->assertSee('Membresías por mes')
        ->assertSee('Tendencia de ingresos')
        ->assertSee('Membresías por plan')
        ->assertSee('Administrar planes')
        ->assertSee('Ver miembros')
        ->assertSee('Solicitudes de privacidad')
        ->assertSee('Ana Socia')
        ->assertSee('Beto Socio')
        ->assertSee('Por vencer');

    $dashboard = $response->viewData('dashboard');

    expect(metricsByLabel($dashboard['metrics']))->toMatchArray([
        'Socios' => 2,
        'Membresías activas' => 1,
        'Pendientes de pago' => 1,
        'Planes activos' => 2,
        'Sedes activas' => 1,
        'Ingresos totales' => 89900.0,
    ])
        ->and($dashboard['comparison'][0]['value'])->toBe(2)
        ->and($dashboard['comparison'][1]['value'])->toBe(89900.0)
        ->and(end($dashboard['membershipsByMonth']))->toBe(['new' => 2, 'active' => 1, 'cancelled' => 0])
        ->and(end($dashboard['revenueByMonth']))->toBe(89900.0)
        ->and($dashboard['byPlan'])->toEqualCanonicalizing([
            ['label' => 'Plan Básico', 'value' => 1],
            ['label' => 'Plan Premium', 'value' => 1],
        ])
        ->and($dashboard['alerts'])->toBe(1);
});

it('shows a member only their own membership, payments and latest records', function (): void {
    $response = $this->actingAs($this->ana)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Tu membresía actual')
        ->assertSee('Mis pagos por mes')
        ->assertSee('Escoger un plan')
        ->assertSee('Ver mi membresia')
        ->assertDontSee('Beto Socio')
        ->assertDontSee('Indicadores del club');

    $dashboard = $response->viewData('dashboard');

    expect(metricsByLabel($dashboard['metrics']))->toMatchArray([
        'Membresía actual' => 'Plan Básico',
        'Mis membresías' => 1,
        'Total pagado' => 89900.0,
    ])
        ->and(collect($dashboard['latest'])->pluck('id')->all())->toBe([$this->anaMembership->id])
        ->and($dashboard['currentMembership']['status']['label'])->toBe('Por vencer')
        ->and(end($dashboard['revenueByMonth']))->toBe(89900.0);

    $this->actingAs($this->ana)->get(route('admin.dashboard'))->assertForbidden();
});

it('flags pending memberships without payment after three days and expired active memberships', function (): void {
    $this->travel(4)->days();
    dashboardMembership($this->ana, $this->premiumPlan, $this->sede, 'active', [
        'start_date' => now()->subMonth(),
        'end_date' => now()->subDay(),
    ]);
    $master = User::factory()->create(['role' => 'master']);

    $dashboard = $this->actingAs($master)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Pago pendiente')
        ->assertSee('Vencida')
        ->viewData('dashboard');

    expect($dashboard['alerts'])->toBe(3);
});

it('redirects guests to the login page', function (): void {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});
