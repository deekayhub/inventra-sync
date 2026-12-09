<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('tenant verification links keep the application port', function () {
    $tenant = Tenant::create(['name' => 'Acme']);
    $tenant->domains()->create(['domain' => 'acme']);

    $user = User::factory()->unverified()->create(['tenant_id' => $tenant->id]);

    $this->app->instance('request', Request::create('http://localhost:8000/register'));

    $actionUrl = (new VerifyEmail)->toMail($user)->actionUrl;

    expect($actionUrl)->toStartWith('http://acme.saas.test:8000/verify-email/'.$user->id.'/');
});

test('tenant email can be verified from a link without an existing session', function () {
    $tenant = Tenant::create(['name' => 'Acme']);
    $tenant->domains()->create(['domain' => 'acme']);

    $user = User::factory()->unverified()->create(['tenant_id' => $tenant->id]);

    $this->app->instance('request', Request::create('http://localhost:8000/register'));

    $verificationUrl = (new VerifyEmail)->toMail($user)->actionUrl;

    $response = $this->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and($response->headers->get('Location'))->toStartWith('http://saas.test');
});
