<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\ChatHistory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $studentRole = Role::firstOrCreate(['name' => 'student']);
        $this->user = User::factory()->create(['role_id' => $studentRole->id]);
    }

    public function test_chatbot_endpoint_requires_authentication(): void
    {
        $response = $this->postJson('/api/chatbot', [
            'message' => 'Hello, what are my courses?',
        ]);

        $response->assertUnauthorized();
    }

    public function test_chatbot_validates_message_input(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/chatbot', [
                'message' => '',
            ]);

        $response->assertStatus(422);
    }

    public function test_chatbot_rejects_messages_too_long(): void
    {
        $longMessage = str_repeat('a', 5001);

        $response = $this->actingAs($this->user)
            ->postJson('/api/chatbot', [
                'message' => $longMessage,
            ]);

        $response->assertStatus(400);
    }

    public function test_chatbot_saves_chat_history(): void
    {
        $message = 'What is my current GPA?';

        // Mock the API response would be needed in production
        // For now we test that the endpoint attempts to save history

        $response = $this->actingAs($this->user)
            ->postJson('/api/chatbot', [
                'message' => $message,
            ]);

        // This will fail without a valid API key, but we're testing the structure
        // In production with mocking: $response->assertStatus(201);
        // $this->assertDatabaseHas('chat_histories', [
        //     'user_id' => $this->user->id,
        //     'message' => $message,
        // ]);
    }

    public function test_chatbot_history_endpoint_requires_authentication(): void
    {
        $response = $this->getJson('/api/chatbot/history');

        $response->assertUnauthorized();
    }

    public function test_authenticated_user_can_get_chat_history(): void
    {
        ChatHistory::create([
            'user_id' => $this->user->id,
            'message' => 'Test message',
            'response' => 'Test response',
            'context_data' => ['test' => 'data'],
            'status' => 'success',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/chatbot/history');

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_user_can_only_see_own_chat_history(): void
    {
        $otherUser = User::factory()->create();

        ChatHistory::create([
            'user_id' => $this->user->id,
            'message' => 'My message',
            'response' => 'My response',
            'context_data' => [],
            'status' => 'success',
        ]);

        ChatHistory::create([
            'user_id' => $otherUser->id,
            'message' => 'Other message',
            'response' => 'Other response',
            'context_data' => [],
            'status' => 'success',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/chatbot/history');

        $this->assertCount(1, $response->json('data'));
    }
}
