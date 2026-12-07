<?php

use App\Models\Membership;
use App\Models\Plan;
use App\Models\Sede;
use App\Models\User;

function memberWithMembership(string $name, ?string $status, array $attributes = []): User
{
    $member = User::factory()->create(['name' => $name]);

    if ($status) {
        Membership::create([
            'user_id' => $member->id,
            'plan_id' => Plan::firstOrCreate(['name' => 'Plan listado'], ['price' => 50000])->id,
            'sede_id' => Sede::firstOrCreate(['name' => 'Sede listado'])->id,
            'price_at_signup' => 50000,
            'status' => $status,
            ...$attributes,
        ]);
    }

    return $member;
}

beforeEach(function () {
    $this->master = User::factory()->create(['role' => 'master', 'name' => 'Zoe Admin']);
});

it('searches members by name, username, email or document', function () {
    memberWithMembership('Ana Buscada', 'active');
    memberWithMembership('Beto Oculto', 'active');
    User::factory()->create(['name' => 'Carla Cédula', 'cedula' => '99887766']);

    $this->actingAs($this->master)->get(route('admin.miembros.index', ['buscar' => 'Buscada']))
        ->assertOk()->assertSee('Ana Buscada')->assertDontSee('Beto Oculto');

    $this->actingAs($this->master)->get(route('admin.miembros.index', ['buscar' => '99887766']))
        ->assertOk()->assertSee('Carla Cédula')->assertDontSee('Ana Buscada');

    $this->actingAs($this->master)->get(route('admin.miembros.index', ['buscar' => 'nadie-coincide']))
        ->assertOk()->assertSee('No hay miembros con estos filtros');
});

it('filters members by the computed membership status', function (string $filter, string $expected) {
    memberWithMembership('Activa Lejana', 'active', ['start_date' => now()->subDays(5), 'end_date' => now()->addDays(25)]);
    memberWithMembership('Activa Por Vencer', 'active', ['start_date' => now()->subDays(25), 'end_date' => now()->addDays(3)]);
    memberWithMembership('Activa Vencida', 'active', ['start_date' => now()->subDays(40), 'end_date' => now()->subDays(2)]);
    memberWithMembership('Solo Pendiente', 'pending');
    memberWithMembership('Solo Cancelada', 'cancelled');
    memberWithMembership('Sin Nada', null);

    $names = ['Activa Lejana', 'Activa Por Vencer', 'Activa Vencida', 'Solo Pendiente', 'Solo Cancelada', 'Sin Nada'];

    $response = $this->actingAs($this->master)->get(route('admin.miembros.index', ['estado' => $filter]))->assertOk();

    $response->assertSee($expected);
    foreach (array_diff($names, [$expected]) as $name) {
        $response->assertDontSee($name);
    }
})->with([
    ['activa', 'Activa Lejana'],
    ['por-vencer', 'Activa Por Vencer'],
    ['vencida', 'Activa Vencida'],
    ['pendiente', 'Solo Pendiente'],
    ['cancelada', 'Solo Cancelada'],
    ['sin-membresia', 'Sin Nada'],
]);

it('ignores an unknown status filter', function () {
    memberWithMembership('Ana Visible', 'active');

    $this->actingAs($this->master)->get(route('admin.miembros.index', ['estado' => 'inventado']))
        ->assertOk()->assertSee('Ana Visible');
});

it('does not let members open the members list', function () {
    $member = memberWithMembership('Ana Socia', 'active');

    $this->actingAs($member)->get(route('admin.miembros.index'))->assertForbidden();
});
