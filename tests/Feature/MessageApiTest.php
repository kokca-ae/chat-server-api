<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Chat $chat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create(['username' => 'test_user']);
        $this->chat = Chat::create(['name' => 'test_chat']);
        $this->chat->users()->attach($this->user->id);
    }

    public function test_can_send_text_message(): void
    {
        $response = $this->postJson('/messages/add', [
            'chat' => $this->chat->id,
            'author' => $this->user->id,
            'type' => 'text',
            'content' => 'Hello, world!',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['id']);

        $this->assertDatabaseHas('messages', [
            'chat_id' => $this->chat->id,
            'author_id' => $this->user->id,
            'content_type' => 'TEXT',
            'content' => 'Hello, world!',
        ]);
    }

    public function test_can_send_image_message(): void
    {
        // Create a small base64 encoded image
        $imageData = base64_encode(file_get_contents(__DIR__ . '/../fixtures/test-image.png'));

        $response = $this->postJson('/messages/add', [
            'chat' => $this->chat->id,
            'author' => $this->user->id,
            'type' => 'image',
            'content' => $imageData,
            'ext' => 'png',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['id']);

        $message = Message::find($response->json('id'));
        $this->assertEquals('IMAGE', $message->content_type);
        $this->assertStringContainsString('uploads/', $message->content);
    }

    public function test_cannot_send_message_to_non_existent_chat(): void
    {
        $response = $this->postJson('/messages/add', [
            'chat' => 99999,
            'author' => $this->user->id,
            'type' => 'text',
            'content' => 'Hello',
        ]);

        $response->assertStatus(422);
    }

    public function test_cannot_send_message_from_non_member(): void
    {
        $otherUser = User::create(['username' => 'other_user']);

        $response = $this->postJson('/messages/add', [
            'chat' => $this->chat->id,
            'author' => $otherUser->id,
            'type' => 'text',
            'content' => 'Hello',
        ]);

        $response->assertStatus(403);
    }

    public function test_can_get_chat_messages(): void
    {
        Message::create([
            'chat_id' => $this->chat->id,
            'author_id' => $this->user->id,
            'content_type' => 'TEXT',
            'content' => 'Message 1',
        ]);

        Message::create([
            'chat_id' => $this->chat->id,
            'author_id' => $this->user->id,
            'content_type' => 'TEXT',
            'content' => 'Message 2',
        ]);

        $response = $this->postJson('/messages/get', [
            'chat' => $this->chat->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonCount(2);
    }

    public function test_messages_are_sorted_chronologically(): void
    {
        $message1 = Message::create([
            'chat_id' => $this->chat->id,
            'author_id' => $this->user->id,
            'content_type' => 'TEXT',
            'content' => 'First message',
        ]);

        sleep(1);

        $message2 = Message::create([
            'chat_id' => $this->chat->id,
            'author_id' => $this->user->id,
            'content_type' => 'TEXT',
            'content' => 'Second message',
        ]);

        $response = $this->postJson('/messages/get', [
            'chat' => $this->chat->id,
        ]);

        $messages = $response->json();
        $this->assertEquals($message1->id, $messages[0]['id']);
        $this->assertEquals($message2->id, $messages[1]['id']);
    }

    public function test_cannot_get_messages_for_non_existent_chat(): void
    {
        $response = $this->postJson('/messages/get', [
            'chat' => 99999,
        ]);

        $response->assertStatus(422);
    }

    public function test_image_extension_required_for_image_type(): void
    {
        $response = $this->postJson('/messages/add', [
            'chat' => $this->chat->id,
            'author' => $this->user->id,
            'type' => 'image',
            'content' => base64_encode('fake image'),
        ]);

        $response->assertStatus(422);
    }
}
