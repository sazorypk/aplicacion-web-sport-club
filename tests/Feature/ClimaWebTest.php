<?php

use App\Models\Sede;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();
    Sede::create(['name' => 'Sede Norte', 'is_active' => true]);
    Sede::create(['name' => 'Sede Cerrada', 'is_active' => false]);
});

it('muestra el clima de las sedes activas al socio y al administrador', function (string $role) {
    Http::fake(['*' => Http::response(['current' => [
        'time' => '2026-12-06T10:00', 'temperature_2m' => 24.5, 'relative_humidity_2m' => 70,
        'precipitation' => 0.0, 'wind_speed_10m' => 8.2, 'weather_code' => 0,
    ]])]);

    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('clima'))->assertOk()
        ->assertSee('Clima de sedes')
        ->assertSee('Sede Norte')->assertSee('Bello, Antioquia')
        ->assertSee('24.5 °C', false)->assertSee('Despejado')
        ->assertSee('Apto para entrenar afuera')
        ->assertDontSee('Sede Cerrada')
        ->assertDontSee('open-meteo');
})->with(['member', 'master']);

it('avisa sin detalles técnicos cuando el servicio de clima falla', function () {
    Http::fake(['*' => Http::response([], 500)]);

    $this->actingAs(User::factory()->create(['role' => 'member']))
        ->get(route('clima'))->assertOk()
        ->assertSee('No pudimos consultar el clima de esta sede');
});

it('pide iniciar sesión para ver el clima', function () {
    $this->get(route('clima'))->assertRedirect(route('login'));
});
