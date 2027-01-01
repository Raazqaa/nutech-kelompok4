<?php

use App\Models\Auction;
use App\Models\User;
use App\Services\TokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function apiUser(string $role = User::ROLE_SELLER): User
{
    return User::factory()->create(['role' => $role]);
}

function bearer(User $user): array
{
    // Lupakan user request sebelumnya supaya tiap request benar-benar membaca token.
    app('auth')->forgetGuards();

    return ['Authorization' => 'Bearer '.app(TokenService::class)->issue($user)];
}

function auctionPayload(): array
{
    return [
        'title' => 'Roti Sisa Pagi',
        'description' => 'Masih layak konsumsi.',
        'category' => Auction::CATEGORIES[0],
        'quantity' => '1 kotak',
        'starting_price' => 10000,
        'min_increment' => 1000,
        'expires_at' => now()->addDay()->toIso8601String(),
        'ends_at' => now()->addHours(3)->toIso8601String(),
    ];
}

it('mendaftar lalu login dan memakai token', function () {
    $this->postJson('/api/register', [
        'name' => 'Sari', 'email' => 'sari@example.test', 'role' => 'seller',
        'password' => 'rahasia-banget', 'password_confirmation' => 'rahasia-banget',
    ])->assertCreated()->assertJsonStructure(['token', 'token_type', 'expires_in']);

    $token = $this->postJson('/api/login', ['email' => 'sari@example.test', 'password' => 'rahasia-banget'])
        ->assertOk()->json('token');

    $this->getJson('/api/me', ['Authorization' => "Bearer {$token}"])
        ->assertOk()->assertJsonPath('data.email', 'sari@example.test')->assertJsonMissingPath('data.password');
});

it('menolak password salah', function () {
    $user = apiUser();

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'salah-total'])->assertUnauthorized();
});

it('menolak request tanpa token, token rusak, dan token kedaluwarsa', function () {
    $this->getJson('/api/me')->assertUnauthorized();
    $this->getJson('/api/me', ['Authorization' => 'Bearer bukan.token.asli'])->assertUnauthorized();

    config(['jwt.ttl' => -60]);
    $this->getJson('/api/me', bearer(apiUser()))->assertUnauthorized();
});

it('menolak token yang ditandatangani kunci lain atau user yang sudah dihapus', function () {
    $user = apiUser();
    $headers = bearer($user);

    config(['jwt.secret' => str_repeat('x', 64)]);
    $this->getJson('/api/me', $headers)->assertUnauthorized();

    $headers = bearer($user);
    $user->delete();
    $this->getJson('/api/me', $headers)->assertUnauthorized();
});

it('mengizinkan penjual mengelola barang miliknya', function () {
    $seller = apiUser();

    $id = $this->postJson('/api/auctions', auctionPayload(), bearer($seller))
        ->assertCreated()->json('data.id');

    $this->getJson('/api/auctions')->assertOk()->assertJsonPath('total', 1);
    $this->getJson("/api/auctions/{$id}")->assertOk()->assertJsonPath('data.title', 'Roti Sisa Pagi');

    $this->putJson("/api/auctions/{$id}", [...auctionPayload(), 'title' => 'Roti Baru'], bearer($seller))
        ->assertOk()->assertJsonPath('data.title', 'Roti Baru');

    $this->putJson("/api/auctions/{$id}", auctionPayload(), bearer(apiUser()))->assertForbidden();
    $this->deleteJson("/api/auctions/{$id}", [], bearer(apiUser()))->assertForbidden();
    $this->deleteJson("/api/auctions/{$id}", [], bearer($seller))->assertNoContent();
});

it('membatasi aksi sesuai role dan aturan penawaran', function () {
    $seller = apiUser();
    $buyer = apiUser(User::ROLE_BUYER);
    $id = $this->postJson('/api/auctions', auctionPayload(), bearer($seller))->json('data.id');

    $this->postJson('/api/auctions', auctionPayload(), bearer($buyer))->assertForbidden();
    $this->postJson("/api/auctions/{$id}/bids", ['amount' => 20000], bearer($seller))->assertForbidden();
    $this->postJson("/api/auctions/{$id}/bids", ['amount' => 1000], bearer($buyer))->assertStatus(422);
    $this->postJson("/api/auctions/{$id}/bids", ['amount' => 20000], bearer($buyer))
        ->assertCreated()->assertJsonPath('data.current_price', 20000);

    $this->putJson("/api/auctions/{$id}", auctionPayload(), bearer($seller))->assertStatus(409);
    $this->deleteJson("/api/auctions/{$id}", [], bearer($seller))->assertStatus(409);
});

it('membatasi percobaan login', function () {
    $body = ['email' => 'tebak@example.test', 'password' => 'salah-total'];

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/login', $body)->assertUnauthorized();
    }

    $this->postJson('/api/login', $body)->assertTooManyRequests();
});
