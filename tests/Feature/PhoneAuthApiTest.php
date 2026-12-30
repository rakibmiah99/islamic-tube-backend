<?php

use App\Models\User;
use App\Utils\Sms;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Capture the codes that would have been texted.
 */
function fakeSms(): object
{
    $sms = new class extends Sms
    {
        public array $codes = [];

        public function send(string $phone, string $message): void
        {
            preg_match('/\d{6}/', $message, $matches);
            $this->codes[] = $matches[0];
        }
    };
    app()->instance(Sms::class, $sms);

    return $sms;
}

it('registers with a phone number in any accepted format', function () {
    $this->postJson('/api/user/register', ['name' => 'Rahim', 'phone' => '০১৭১২-৩৪৫৬৭৮', 'password' => 'password1'])
        ->assertCreated()
        ->assertJsonPath('figure.phone', '+8801712345678')
        ->assertJsonMissingPath('figure.password')
        ->assertJsonStructure(['figure' => ['token']]);

    $this->postJson('/api/user/register', ['name' => 'Karim', 'phone' => '+8801712345678', 'password' => 'password1'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'This phone number is already registered.');
});

it('rejects invalid registration input', function () {
    $this->postJson('/api/user/register', ['name' => '', 'phone' => '01212345678', 'password' => 'short'])
        ->assertUnprocessable()
        ->assertJsonStructure(['figure' => ['name', 'phone', 'password']]);
});

it('logs in by phone only', function () {
    User::factory()->create(['phone' => '+8801712345678', 'email' => 'rahim@example.com']);

    $this->postJson('/api/user/login', ['phone' => '01712345678', 'password' => 'password'])->assertOk();
    $this->postJson('/api/user/login', ['phone' => '01712345678', 'password' => 'wrong-password'])
        ->assertNotFound()
        ->assertJsonPath('status', 'error');
    $this->postJson('/api/user/login', ['email' => 'rahim@example.com', 'password' => 'password'])->assertUnprocessable();
});

it('returns the current user and revokes the token on logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('MyApp')->plainTextToken;

    $this->withToken($token)->getJson('/api/user/me')->assertOk()->assertJsonPath('figure.phone', $user->phone);
    $this->withToken($token)->postJson('/api/user/logout')->assertOk();

    expect($user->tokens()->count())->toBe(0);
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/user/me')->assertUnauthorized();
});

it('resets the password with the texted code and signs out old sessions', function () {
    $sms = fakeSms();
    $user = User::factory()->create(['phone' => '+8801712345678']);
    $user->createToken('MyApp');

    $this->postJson('/api/user/password/forgot', ['phone' => '01712345678'])->assertOk();
    $payload = ['phone' => '01712345678', 'code' => $sms->codes[0], 'password' => 'new-password'];
    $this->postJson('/api/user/password/reset', $payload)->assertOk();

    expect($user->tokens()->count())->toBe(0);
    $this->postJson('/api/user/login', ['phone' => '01712345678', 'password' => 'new-password'])->assertOk();
    $this->postJson('/api/user/password/reset', $payload)->assertUnprocessable();
});

it('stops accepting a code after five wrong guesses', function () {
    $sms = fakeSms();
    User::factory()->create(['phone' => '+8801712345678']);
    $this->postJson('/api/user/password/forgot', ['phone' => '01712345678'])->assertOk();
    $wrong = $sms->codes[0] === '111111' ? '222222' : '111111';
    $payload = ['phone' => '01712345678', 'password' => 'new-password'];

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/user/password/reset', [...$payload, 'code' => $wrong])->assertUnprocessable();
    }

    $this->postJson('/api/user/password/reset', [...$payload, 'code' => $sms->codes[0]])->assertTooManyRequests();
});

it('rejects an expired code', function () {
    $sms = fakeSms();
    User::factory()->create(['phone' => '+8801712345678']);
    $this->postJson('/api/user/password/forgot', ['phone' => '01712345678'])->assertOk();

    $this->travel(11)->minutes();

    $this->postJson('/api/user/password/reset', ['phone' => '01712345678', 'code' => $sms->codes[0], 'password' => 'new-password'])
        ->assertUnprocessable();
});

it('limits how many codes one number can request', function () {
    fakeSms();
    User::factory()->create(['phone' => '+8801712345678']);

    foreach (range(1, 3) as $request) {
        $this->postJson('/api/user/password/forgot', ['phone' => '01712345678'])->assertOk();
    }

    $this->postJson('/api/user/password/forgot', ['phone' => '01712345678'])->assertTooManyRequests();
    $this->postJson('/api/user/password/forgot', ['phone' => '01812345678'])->assertNotFound();
});
