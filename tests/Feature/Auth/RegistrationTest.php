<?php

use App\Models\User;

it('registers a user and creates their company as owner', function () {
    $response = $this->postJson('/api/v1/register', [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'company_name' => 'Analytical Engines Inc',
    ]);

    $response->assertCreated()
        ->assertJsonPath('user.email', 'ada@example.com')
        ->assertJsonPath('user.companies.0.name', 'Analytical Engines Inc')
        ->assertJsonPath('user.companies.0.role', 'owner')
        ->assertJsonStructure(['user', 'token']);

    $this->assertDatabaseHas('users', ['email' => 'ada@example.com']);
    $this->assertDatabaseHas('companies', ['name' => 'Analytical Engines Inc']);
});

it('rejects registration with a duplicate email', function () {
    User::factory()->create(['email' => 'ada@example.com']);

    $response = $this->postJson('/api/v1/register', [
        'name' => 'Ada',
        'email' => 'ada@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'company_name' => 'Acme',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors('email');
});
