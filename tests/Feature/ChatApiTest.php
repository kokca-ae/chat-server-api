<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_chat(): void
    {
        $user1 = User::create(['username' => 'user1']);
        $user2 = User::create(['username' => 'user2']);

        $response = $this->postJson('/chats/add', [
            'name' => 'test_chat',
            'users' => [$user1->id, $user2->id],
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['id']);

        $this->assertDatabaseHas('chats', [
            'name' => 'test_chat',
        ]);

        $chat = Chat::where('name', 'test_chat')->first();
        $this->assertCount(2, $chat->users);
    }

    public function test_cannot_create_chat_with_duplicate_name(): void
    {
        $user = User::create(['username' => 'user1']);
        Chat::create(['name' => 'existing_chat']);

        $response = $this->postJson('/chats/add', [
            'name' => 'existing_chat',
            'users' => [$user->id],
        ]);

        $response->assertStatus(422);
    }

    public function test_cannot_create_chat_without_users(): void
    {
        $response = $this->postJson('/chats/add', [
            'name' => 'test_chat',
            'users' => [],
        ]);

        $response->assertStatus(422);
    }

    public function test_cannot_create_chat_with_non_existent_user(): void
    {
        $response = $this->postJson('/chats/add', [
            'name' => 'test_chat',
            'users' => [99999],
        ]);

        $response->assertStatus(422);
    }

    public function test_can_get_user_chats(): void
    {
        $user1 = User::create(['username' => 'user1']);
        $user2 = User::create(['username' => 'user2']);
        
        $chat1 = Chat::create(['name' => 'chat1']);
        $chat1->users()->attach([$user1->id, $user2->id]);
        
        $chat2 = Chat::create(['name' => 'chat2']);
        $chat2->users()->attach([$user1->id]);

        $response = $this->postJson('/chats/get', [
            'user' => $user1->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonCount(2);
    }

    public function test_cannot_get_chats_for_non_existent_user(): void
    {
        $response = $this->postJson('/chats/get', [
            'user' => 99999,
        ]);

        $response->assertStatus(422);
    }

    public function test_chats_are_sorted_by_last_message(): void
    {
        $user = User::create(['username' => 'user1']);
        
        $chat1 = Chat::create(['name' => 'chat1']);
        $chat1->users()->attach($user->id);
        
        $chat2 = Chat::create(['name' => 'chat2']);
        $chat2->users()->attach($user->id);

        // Add message to chat2 (should appear first)
        $this->postJson('/messages/add', [
            'chat' => $chat2->id,
            'author' => $user->id,
            'type' => 'text',
            'content' => 'Latest message',
        ]);

        sleep(1); // Ensure different timestamps

        $response = $this->postJson('/chats/get', [
            'user' => $user->id,
        ]);

        $chats = $response->json();
        $this->assertEquals($chat2->id, $chats[0]['id']);
    }
}
