<?php

use App\Models\Membership;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Sentry\SentrySdk;
use Sentry\State\HubInterface;

function createMemberUser(array $attributes = []): User
{
    return User::factory()->create([
        'role' => 'member',
        ...$attributes,
    ]);
}

function createMasterUser(array $attributes = []): User
{
    return User::factory()->create([
        'role' => 'master',
        ...$attributes,
    ]);
}

it('authenticates a user via api login, exposes me without sensitive fields, and revokes token on logout', function (): void {
    $user = createMemberUser([
        'email' => 'api-member@sportclub.test',
    ]);

    $loginResponse = $this->postJson('/api/v1/login', [
        'email' => 'api-member@sportclub.test',
        'password' => 'password',
        'device_name' => 'Android Test',
    ]);

    $loginResponse
        ->assertOk()
        ->assertJsonStructure(['token', 'token_type', 'expires_in_minutes', 'user' => ['id', 'name', 'email', 'role']])
        ->assertJsonMissingPath('user.password');

    $token = $loginResponse->json('token');

    $this->withToken($token)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.email', 'api-member@sportclub.test');

    $this->withToken($token)
        ->postJson('/api/v1/logout')
        ->assertOk();

    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/v1/me')
        ->assertUnauthorized();
});

it('authenticates a user via api login with the username, like the web login', function (): void {
    createMemberUser([
        'username' => 'socio.api',
    ]);

    $this->postJson('/api/v1/login', [
        'username' => 'socio.api',
        'password' => 'password',
        'device_name' => 'App movil',
    ])
        ->assertOk()
        ->assertJsonPath('user.username', 'socio.api')
        ->assertJsonStructure(['token']);
});

it('returns 422 under username when the username or password is wrong, and requires a credential', function (): void {
    createMemberUser([
        'username' => 'socio.api',
    ]);

    $this->postJson('/api/v1/login', [
        'username' => 'socio.api',
        'password' => 'wrong-password',
        'device_name' => 'App movil',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['username'])
        ->assertJsonMissingValidationErrors(['email']);

    $this->postJson('/api/v1/login', [
        'password' => 'password',
        'device_name' => 'App movil',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['username']);
});

it('returns 422 on invalid login credentials and 429 when login rate limit is exceeded', function (): void {
    createMemberUser([
        'email' => 'bruteforce@sportclub.test',
    ]);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->postJson('/api/v1/login', [
            'email' => 'bruteforce@sportclub.test',
            'password' => 'wrong-password',
            'device_name' => 'Bruno',
        ])->assertStatus(422);
    }

    $this->postJson('/api/v1/login', [
        'email' => 'bruteforce@sportclub.test',
        'password' => 'wrong-password',
        'device_name' => 'Bruno',
    ])->assertStatus(429);
});

it('enforces 401 without token, 403 for member on admin plan routes, and 404 for missing plan', function (): void {
    $this->getJson('/api/v1/plans')->assertUnauthorized();

    $member = createMemberUser();
    Sanctum::actingAs($member);

    $this->postJson('/api/v1/plans', [
        'name' => 'Plan Prohibido',
        'price' => 50000,
    ])->assertForbidden();

    $this->getJson('/api/v1/plans/999999')->assertNotFound();
});

it('returns 429 for repeated logins to the same account across varying client addresses', function (): void {
    $this->freezeTime();

    for ($attempt = 1; $attempt <= 11; $attempt++) {
        $this->withServerVariables(['REMOTE_ADDR' => "192.0.2.{$attempt}"])
            ->postJson('/api/v1/login', [
                'email' => 'rate-limit@sportclub.test',
                'password' => 'wrong-password',
                'device_name' => 'Bruno',
            ])->assertStatus($attempt <= 10 ? 422 : 429);
    }
});

it('sends a rejected API request to Better Stack without forwarding request data', function (): void {
    $this->freezeTime();
    config([
        'services.better_stack.ingest_host' => 'logs.example.betterstackdata.com',
        'services.better_stack.source_token' => 'fake-source-token',
    ]);
    Http::preventStrayRequests();
    Http::fake(['https://logs.example.betterstackdata.com/' => Http::response(status: 202)]);

    $this->withToken('private-client-token')->getJson('/api/v1/me?private=marker')
        ->assertUnauthorized();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://logs.example.betterstackdata.com/'
        && $request->hasHeader('Authorization', 'Bearer fake-source-token')
        && $request->data() === [
            'dt' => now()->toISOString(),
            'message' => 'Sport Club API request',
            'method' => 'GET',
            'route' => 'api.v1.me',
            'status' => 401,
        ]);
});

it('returns 403 before validating plan data when a member cannot create or update plans', function (): void {
    $plan = Plan::create([
        'name' => 'Plan existente',
        'price' => 50000,
        'is_active' => true,
        'discipline_limit' => 1,
    ]);
    Sanctum::actingAs(createMemberUser());

    $this->postJson('/api/v1/plans', [
        'name' => $plan->name,
        'price' => -1,
    ])->assertForbidden();

    $this->patchJson("/api/v1/plans/{$plan->id}", [
        'price' => -1,
    ])->assertForbidden();

    $this->assertDatabaseHas('plans', ['id' => $plan->id, 'price' => 50000]);
});

it('allows master to manage plans and members to filter paginated plans', function (): void {
    $master = createMasterUser();
    Sanctum::actingAs($master);

    $createResponse = $this->postJson('/api/v1/plans', [
        'name' => 'Plan API Test',
        'description' => 'Creado desde la API',
        'price' => 99000,
        'is_active' => true,
        'discipline_limit' => 2,
    ]);

    $createResponse
        ->assertCreated()
        ->assertJsonPath('data.name', 'Plan API Test');

    $planId = $createResponse->json('data.id');

    $this->getJson('/api/v1/plans?search=API&is_active=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonStructure(['data', 'links', 'meta']);

    $this->patchJson("/api/v1/plans/{$planId}", [
        'price' => 105000,
    ])->assertOk()->assertJsonPath('data.price', 105000);

    $this->deleteJson("/api/v1/plans/{$planId}")->assertOk();
});

it('allows member to create a membership, prevents viewing others, and activates on simulated payment', function (): void {
    $plan = Plan::create([
        'name' => 'Plan Básico Test',
        'description' => '1 disciplina',
        'price' => 89900,
        'is_active' => true,
        'includes_all_disciplines' => false,
        'discipline_limit' => 1,
    ]);

    $sede = Sede::create([
        'name' => 'Sede Norte',
        'address' => 'Bello',
        'is_active' => true,
    ]);

    $member = createMemberUser();
    $otherMember = createMemberUser();

    Sanctum::actingAs($member);

    $membershipResponse = $this->postJson('/api/v1/memberships', [
        'plan_id' => $plan->id,
        'sede_id' => $sede->id,
        'disciplines' => ['Fútbol'],
    ]);

    $membershipResponse
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending');

    $membershipId = $membershipResponse->json('data.id');

    $this->postJson('/api/v1/memberships', [
        'plan_id' => $plan->id,
        'sede_id' => $sede->id,
        'disciplines' => ['Natación'],
    ])->assertStatus(422);

    $paymentResponse = $this->postJson('/api/v1/payments', [
        'membership_id' => $membershipId,
        'method' => 'simulated',
    ]);

    $paymentResponse
        ->assertCreated()
        ->assertJsonPath('data.status', 'paid');

    expect(Membership::find($membershipId)?->status)->toBe('active');
    expect(Payment::where('membership_id', $membershipId)->count())->toBe(1);

    Sanctum::actingAs($otherMember);

    $this->getJson("/api/v1/memberships/{$membershipId}")->assertForbidden();
});

it('returns dashboard indicators for member and master roles', function (): void {
    $member = createMemberUser();
    Sanctum::actingAs($member);

    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('role', 'member')
        ->assertJsonStructure(['role', 'metrics' => ['has_active_membership', 'memberships_count', 'total_paid']]);

    $master = createMasterUser();
    Sanctum::actingAs($master);

    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('role', 'master')
        ->assertJsonStructure(['role', 'metrics' => ['total_members', 'active_memberships', 'total_simulated_revenue']]);
});

it('consumes public apis with caching and returns controlled 503 when external service fails', function (): void {
    Cache::flush();

    $sede = Sede::create([
        'name' => 'Sede Norte',
        'address' => 'Calle 52 # 48-35, Bello',
        'is_active' => true,
    ]);

    $member = createMemberUser();
    Sanctum::actingAs($member);

    Http::fake([
        'api-colombia.com/*' => Http::response([
            ['id' => 1, 'name' => 'Antioquia', 'municipalities' => 125, 'population' => 6677930],
        ], 200),
        'api.open-meteo.com/*' => Http::response([
            'current' => [
                'time' => '2026-11-28T12:00',
                'temperature_2m' => 24.5,
                'relative_humidity_2m' => 65,
                'precipitation' => 0.0,
                'wind_speed_10m' => 8.2,
                'weather_code' => 1,
            ],
        ], 200),
    ]);

    $this->getJson('/api/v1/departamentos')
        ->assertOk()
        ->assertJsonPath('available', true)
        ->assertJsonPath('source', 'api-colombia.com')
        ->assertJsonPath('data.0.name', 'Antioquia');

    $this->getJson('/api/v1/departamentos')
        ->assertOk()
        ->assertJsonPath('source', 'api-colombia.com (cache)')
        ->assertJsonPath('data.0.name', 'Antioquia');

    $this->getJson("/api/v1/sedes/{$sede->id}/clima")
        ->assertOk()
        ->assertJsonPath('available', true)
        ->assertJsonPath('weather.outdoor_suitable', true);

    Http::assertSentCount(2);
});

it('returns controlled 503 when external public api fails', function (): void {
    Cache::flush();

    $sede = Sede::create([
        'name' => 'Sede Sur',
        'address' => 'Envigado',
        'is_active' => true,
    ]);

    $member = createMemberUser();
    Sanctum::actingAs($member);

    Http::fake([
        'api.open-meteo.com/*' => Http::response([], 500),
    ]);

    $originalHub = SentrySdk::getCurrentHub();
    $hub = Mockery::mock(HubInterface::class);
    $hub->shouldReceive('captureException')->once()->with(Mockery::type(RequestException::class), null);

    try {
        SentrySdk::setCurrentHub($hub);
        $this->getJson("/api/v1/sedes/{$sede->id}/clima")
            ->assertStatus(503)
            ->assertJsonPath('available', false);
    } finally {
        SentrySdk::setCurrentHub($originalHub);
    }
});

it('exposes scramble api documentation', function (): void {
    $this->get('/docs/api')->assertOk();
    $this->get('/docs/api.json')
        ->assertOk()
        ->assertJsonPath('components.securitySchemes.http.scheme', 'bearer')
        ->assertJsonPath('paths./v1/login.post.security', []);
});
