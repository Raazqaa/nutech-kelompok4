<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('guest can view register and login pages', function () {
    $this->get(route('register'))->assertOk()->assertSee('Daftar Akun LelangSisa');
    $this->get(route('login'))->assertOk()->assertSee('Masuk ke LelangSisa');
});

test('user can register as buyer and is redirected to catalog', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Pembeli Test',
        'email' => 'buyer@example.com',
        'role' => User::ROLE_BUYER,
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ]);

    $response->assertRedirect(route('auctions.index'));
    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'email' => 'buyer@example.com',
        'role' => User::ROLE_BUYER,
    ]);
});

test('user can register as seller and is redirected to seller dashboard', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Penjual Test',
        'email' => 'seller@example.com',
        'role' => User::ROLE_SELLER,
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ]);

    $response->assertRedirect(route('auctions.mine'));
    $this->assertAuthenticated();
});

test('user can login with valid credentials and logout', function () {
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => Hash::make('SecretPass123!'),
    ]);

    $this->post(route('login.store'), [
        'email' => 'login@example.com',
        'password' => 'SecretPass123!',
    ])->assertRedirect(route('auctions.index'));

    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'))->assertRedirect(route('auctions.index'));
    $this->assertGuest();
});

test('login fails with wrong password', function () {
    User::factory()->create([
        'email' => 'wrong@example.com',
        'password' => Hash::make('CorrectPass123!'),
    ]);

    $this->post(route('login.store'), [
        'email' => 'wrong@example.com',
        'password' => 'WrongPass123!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});
