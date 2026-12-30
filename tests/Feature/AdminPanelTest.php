<?php

use App\Models\Admin;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('sends guests to the login page', function () {
    $this->get('/admin')->assertRedirect(route('admin.login'));
    $this->get(route('admin.login'))->assertOk()->assertSee('Log In');
    $this->get(route('admin.register'))->assertOk()->assertSee('Sign Up');
});

it('signs up a new admin without creating an app user', function () {
    $this->post(route('admin.register.store'), [
        'name' => 'New Admin',
        'email' => 'new@example.com',
        'password' => 'secret-pass',
        'password_confirmation' => 'secret-pass',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticated('admin');
    expect(Admin::count())->toBe(1)->and(User::count())->toBe(0);
});

it('rejects a sign up with a taken email or unconfirmed password', function () {
    $admin = Admin::factory()->create();

    $this->post(route('admin.register.store'), ['name' => 'X', 'email' => $admin->email, 'password' => 'secret-pass'])
        ->assertSessionHasErrors(['email', 'password']);

    $this->assertGuest('admin');
});

it('lets an admin sign in and see the dashboard', function () {
    $admin = Admin::factory()->create();
    Video::factory()->create(['title' => 'Surah Mulk']);

    $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('admin.dashboard'));

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Surah Mulk')->assertSee($admin->name);
});

it('keeps app users out of the admin panel', function () {
    $user = User::factory()->create();

    $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->actingAs($user)->get('/admin')->assertRedirect(route('admin.login'));
});

it('signs an admin out', function () {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->post(route('admin.logout'))
        ->assertRedirect(route('admin.login'));

    $this->assertGuest('admin');
});

it('seeds one admin and keeps a changed password on reseed', function () {
    $this->seed(AdminSeeder::class);
    Admin::sole()->update(['password' => 'changed-pass']);
    $this->seed(AdminSeeder::class);

    expect(Hash::check('changed-pass', Admin::sole()->password))->toBeTrue();
});
