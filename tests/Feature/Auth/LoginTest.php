<?php

use App\Models\User;

it('logs in with valid credentials', function () {
    User::factory()->create([
        'email' => 'ada@example.com',
        'password' => bcrypt('password123'),
    ]);

    $response = $this->postJson('/api/v1/login', [
        'email' => 'ada@example.com',
        'password' => 'password123',
    ]);

    $response->assertOk()->assertJsonStructure(['user', 'token']);
});

it('rejects invalid credentials', function () {
    User::factory()->create([
        'email' => 'ada@example.com',
        'password' => bcrypt('password123'),
    ]);

    $response = $this->postJson('/api/v1/login', [
        'email' => 'ada@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('requires authentication for the me endpoint', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
});
