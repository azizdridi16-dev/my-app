<?php

namespace Tests\Unit;

use App\Services\ChatService;
use App\Models\User;
use App\Models\Student;
use App\Models\Course;
use App\Models\Grade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ChatServiceTest extends TestCase
{
    protected ChatService $chatService;
    protected User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->chatService = app(ChatService::class);
        
        // Create test student using factory
        $student_model = Student::factory()->create();
        $this->student = $student_model->user;
        
        // Create courses
        $course1 = Course::factory()->create(['code' => 'CS101', 'name' => 'Programming']);
        $course2 = Course::factory()->create(['code' => 'MATH201', 'name' => 'Calculus']);
        
        // Enroll in courses
        $student_model->enrollments()->create(['course_id' => $course1->id, 'status' => 'active']);
        $student_model->enrollments()->create(['course_id' => $course2->id, 'status' => 'active']);
        
        // Add grades
        Grade::factory()->create(['student_id' => $student_model->id, 'course_id' => $course1->id, 'score' => 85, 'letter_grade' => 'B']);
        Grade::factory()->create(['student_id' => $student_model->id, 'course_id' => $course2->id, 'score' => 92, 'letter_grade' => 'A']);
    }

    public function test_build_system_prompt_returns_string(): void
    {
        $reflection = new \ReflectionMethod($this->chatService, 'buildSystemPrompt');
        $reflection->setAccessible(true);
        $prompt = $reflection->invoke($this->chatService);
        $this->assertIsString($prompt);
    }

    public function test_build_business_context_includes_student_data(): void
    {
        Auth::login($this->student);
        $reflection = new \ReflectionMethod($this->chatService, 'buildBusinessContext');
        $reflection->setAccessible(true);
        $context = $reflection->invoke($this->chatService);
        $this->assertStringContainsString($this->student->name, $context);
    }

    public function test_enrich_user_message_adds_role(): void
    {
        Auth::login($this->student);
        $reflection = new \ReflectionMethod($this->chatService, 'enrichUserMessage');
        $reflection->setAccessible(true);
        $enriched = $reflection->invoke($this->chatService, "What are my grades?");
        $this->assertStringContainsString('student', strtolower($enriched));
    }

    public function test_build_contents_creates_valid_api_structure(): void
    {
        Auth::login($this->student);
        $reflection = new \ReflectionMethod($this->chatService, 'buildContents');
        $reflection->setAccessible(true);
        $contents = $reflection->invoke($this->chatService, "System prompt", "Student context", "What are my grades?", []);
        $this->assertIsArray($contents);
    }

    public function test_extract_response_parses_valid_response(): void
    {
        $responseData = ['candidates' => [['content' => ['parts' => [['text' => 'Your grades are excellent!']]]]]];
        $reflection = new \ReflectionMethod($this->chatService, 'extractResponse');
        $reflection->setAccessible(true);
        $result = $reflection->invoke($this->chatService, $responseData);
        $this->assertEquals('Your grades are excellent!', $result);
    }

    public function test_extract_response_throws_exception_for_invalid_response(): void
    {
        $this->expectException(\Exception::class);
        $reflection = new \ReflectionMethod($this->chatService, 'extractResponse');
        $reflection->setAccessible(true);
        $reflection->invoke($this->chatService, ['candidates' => []]);
    }

    public function test_send_message_throws_exception_when_api_key_missing(): void
    {
        Auth::login($this->student);
        config(['services.gemini.api_key' => null]);
        $service = new ChatService();
        $this->expectException(\Exception::class);
        $service->sendMessage('Hello');
    }

    public function test_start_session_creates_valid_session(): void
    {
        $session = $this->chatService->startSession('Test prompt');
        $this->assertIsArray($session);
        $this->assertArrayHasKey('id', $session);
    }

    public function test_add_message_to_session(): void
    {
        $session = $this->chatService->startSession();
        $updated = $this->chatService->addMessageToSession($session, 'user', 'Hello');
        $this->assertCount(1, $updated['messages']);
        $this->assertEquals('user', $updated['messages'][0]['role']);
    }

    public function test_send_message_makes_http_request(): void
    {
        Auth::login($this->student);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Test response']]]]]], 200)]);
        $response = $this->chatService->sendMessage('Hello');
        $this->assertEquals('Test response', $response);
    }

    public function test_send_message_handles_api_error(): void
    {
        Auth::login($this->student);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([], 500)]);
        $this->expectException(\Exception::class);
        $this->chatService->sendMessage('Hello');
    }
}
