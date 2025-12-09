<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_user(): void
    {
        $response = $this->postJson('/users/add', [
            'username' => 'test_user_1',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['id']);

        $this->assertDatabaseHas('users', [
            'username' => 'test_user_1',
        ]);
    }

    public function test_cannot_create_user_with_duplicate_username(): void
    {
        User::create(['username' => 'existing_user']);

        $response = $this->postJson('/users/add', [
            'username' => 'existing_user',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['error', 'messages']);
    }

    public function test_cannot_create_user_without_username(): void
    {
        $response = $this->postJson('/users/add', []);

        $response->assertStatus(422)
            ->assertJsonStructure(['error', 'messages']);
    }

    public function test_username_must_be_string(): void
    {
        $response = $this->postJson('/users/add', [
            'username' => 12345,
        ]);

        $response->assertStatus(422);
    }
}
