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
        
        // Create test student with courses and grades
        $this->student = User::factory()->create(['role' => 'student']);
        $student_model = Student::factory()->create(['user_id' => $this->student->id]);
        
        // Create courses
        $course1 = Course::factory()->create(['code' => 'CS101', 'name' => 'Programming']);
        $course2 = Course::factory()->create(['code' => 'MATH201', 'name' => 'Calculus']);
        
        // Attach courses to student
        $student_model->courses()->attach([$course1->id, $course2->id]);
        
        // Add grades
        Grade::factory()->create([
            'student_id' => $student_model->id,
            'course_id' => $course1->id,
            'score' => 85,
            'letter_grade' => 'B'
        ]);
        Grade::factory()->create([
            'student_id' => $student_model->id,
            'course_id' => $course2->id,
            'score' => 92,
            'letter_grade' => 'A'
        ]);
    }

    /**
     * Test that ChatService builds system prompt correctly
     * Requirement 5.3.A: Test the construction of IA prompt (validation of format and content)
     */
    public function test_build_system_prompt_returns_string(): void
    {
        $reflection = new \ReflectionMethod($this->chatService, 'buildSystemPrompt');
        $reflection->setAccessible(true);
        
        $prompt = $reflection->invoke($this->chatService);
        
        $this->assertIsString($prompt);
        $this->assertStringContainsString('academic assistant', strtolower($prompt));
        $this->assertStringContainsString('intelligent', strtolower($prompt));
    }

    /**
     * Test that business context retrieves student data
     * Requirement 5.3.A: Test Service class business logic in isolation
     */
    public function test_build_business_context_includes_student_data(): void
    {
        Auth::login($this->student);
        
        $reflection = new \ReflectionMethod($this->chatService, 'buildBusinessContext');
        $reflection->setAccessible(true);
        
        $context = $reflection->invoke($this->chatService);
        
        $this->assertStringContainsString($this->student->name, $context);
        $this->assertStringContainsString($this->student->email, $context);
        $this->assertStringContainsString('CS101', $context);
        $this->assertStringContainsString('MATH201', $context);
        $this->assertStringContainsString('85', $context);
        $this->assertStringContainsString('92', $context);
    }

    /**
     * Test that enriched message includes user role
     * Requirement 5.3.A: Test Service methods in isolation
     */
    public function test_enrich_user_message_adds_role(): void
    {
        Auth::login($this->student);
        
        $reflection = new \ReflectionMethod($this->chatService, 'enrichUserMessage');
        $reflection->setAccessible(true);
        
        $message = "What are my grades?";
        $enriched = $reflection->invoke($this->chatService, $message);
        
        $this->assertStringContainsString('student', strtolower($enriched));
        $this->assertStringContainsString($message, $enriched);
    }

    /**
     * Test that build contents has proper structure for API
     * Requirement 5.3.A: Validate prompt format and content
     */
    public function test_build_contents_creates_valid_api_structure(): void
    {
        Auth::login($this->student);
        
        $reflection = new \ReflectionMethod($this->chatService, 'buildContents');
        $reflection->setAccessible(true);
        
        $prompt = "System prompt";
        $context = "Student context";
        $message = "What are my grades?";
        
        $contents = $reflection->invoke($this->chatService, $prompt, $context, $message, []);
        
        // Verify it's an array
        $this->assertIsArray($contents);
        
        // Verify structure
        foreach ($contents as $item) {
            $this->assertArrayHasKey('role', $item);
            $this->assertArrayHasKey('parts', $item);
            $this->assertIn($item['role'], ['user', 'model']);
        }
    }

    /**
     * Test extract response handles valid Gemini API response
     * Requirement 5.3.A: Test response parsing
     */
    public function test_extract_response_parses_valid_response(): void
    {
        $responseData = [
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Your grades are excellent!']
                        ]
                    ]
                ]
            ]
        ];
        
        $reflection = new \ReflectionMethod($this->chatService, 'extractResponse');
        $reflection->setAccessible(true);
        
        $result = $reflection->invoke($this->chatService, $responseData);
        
        $this->assertEquals('Your grades are excellent!', $result);
    }

    /**
     * Test extract response throws exception for invalid response
     * Requirement 5.3.A: Error handling
     */
    public function test_extract_response_throws_exception_for_invalid_response(): void
    {
        $this->expectException(\Exception::class);
        
        $responseData = ['candidates' => []];
        
        $reflection = new \ReflectionMethod($this->chatService, 'extractResponse');
        $reflection->setAccessible(true);
        
        $reflection->invoke($this->chatService, $responseData);
    }

    /**
     * Test that API key configuration is required
     * Requirement 5.3.A: Error handling
     */
    public function test_send_message_throws_exception_when_api_key_missing(): void
    {
        Auth::login($this->student);
        
        // Mock missing API key
        config(['services.gemini.api_key' => null]);
        
        $service = new ChatService();
        
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('API key is not configured');
        
        $service->sendMessage('Hello');
    }

    /**
     * Test start session creates valid session structure
     * Requirement 5.3.A: Test Service methods
     */
    public function test_start_session_creates_valid_session(): void
    {
        $session = $this->chatService->startSession('Test prompt');
        
        $this->assertIsArray($session);
        $this->assertArrayHasKey('id', $session);
        $this->assertArrayHasKey('created_at', $session);
        $this->assertArrayHasKey('system_prompt', $session);
        $this->assertArrayHasKey('messages', $session);
        $this->assertIsArray($session['messages']);
    }

    /**
     * Test add message to session
     * Requirement 5.3.A: Test Service methods
     */
    public function test_add_message_to_session(): void
    {
        $session = $this->chatService->startSession();
        
        $updated = $this->chatService->addMessageToSession(
            $session,
            'user',
            'Hello'
        );
        
        $this->assertCount(1, $updated['messages']);
        $this->assertEquals('user', $updated['messages'][0]['role']);
        $this->assertEquals('Hello', $updated['messages'][0]['content']);
    }

    /**
     * Integration test: Verify sendMessage makes HTTP call
     * Requirement 5.3.B: Test API integration
     */
    public function test_send_message_makes_http_request(): void
    {
        Auth::login($this->student);
        
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Test response from Gemini']
                            ]
                        ]
                    ]
                ]
            ], 200)
        ]);
        
        $response = $this->chatService->sendMessage('Hello');
        
        $this->assertEquals('Test response from Gemini', $response);
        Http::assertSent(function ($request) {
            return $request->url() &&
                   strpos($request->url(), 'generateContent') !== false;
        });
    }

    /**
     * Test error handling for API failure
     * Requirement 4.5: Error handling is mandatory
     */
    public function test_send_message_handles_api_error(): void
    {
        Auth::login($this->student);
        
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([], 400)
        ]);
        
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Gemini API error');
        
        $this->chatService->sendMessage('Hello');
    }
}
