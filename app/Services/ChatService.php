<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use App\Models\User;

class ChatService
{
    protected ?string $apiKey;
    protected string $apiUrl;
    protected string $model;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');
        $this->apiUrl = config('services.gemini.api_url', 'https://generativelanguage.googleapis.com/v1beta/models');
        $this->model = config('services.gemini.model', 'gemini-flash-latest');
    }

    protected function user(): ?User
    {
        return auth()->user();
    }

    /**
     * Build the system prompt for the AI assistant
     */
    protected function buildSystemPrompt(): string
    {
        return "You are an intelligent academic assistant for a university. "
            . "You help students with their academic inquiries in a natural and conversational way. "
            . "Be friendly, concise, and helpful. "
            . "Always provide accurate information based on the student's data when requested.";
    }

    /**
     * Build business context with student data
     */
    protected function buildBusinessContext(): string
    {
        $user = $this->user();
        if (!$user || !$user->isStudent()) {
            return '';
        }

        $student = $user->student;
        if (!$student) {
            return '';
        }

        $context = "STUDENT INFORMATION:\n";
        $context .= "Name: {$user->name}\n";
        $context .= "Email: {$user->email}\n";
        $context .= "Enrollment Number: {$student->enrollment_number}\n";

        $courses = $student->enrollments()->with('course')->get();
        if ($courses->isNotEmpty()) {
            $context .= "Enrolled Courses:\n";
            foreach ($courses as $enrollment) {
                $context .= "  - {$enrollment->course->code}: {$enrollment->course->name}\n";
            }
        }

        $grades = $student->grades()->with('course')->get();
        if ($grades->isNotEmpty()) {
            $context .= "Grades:\n";
            foreach ($grades as $grade) {
                $context .= "  - {$grade->course->code}: {$grade->score} ({$grade->letter_grade})\n";
            }
        }

        return $context;
    }

    /**
     * Enrich user message with role context
     */
    protected function enrichUserMessage(string $message): string
    {
        $user = $this->user();
        $role = $user && $user->isStudent() ? 'student' : 'user';
        return "[{$role}] {$message}";
    }

    /**
     * Build contents array for Gemini API request
     */
    protected function buildContents(string $prompt, string $context, string $message, array $history = []): array
    {
        $contents = [];

        if (!empty($history)) {
            $contents = $history;
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $prompt . "\n\n" . $context . "\n\nUser message: " . $message]],
        ];

        return $contents;
    }

    /**
     * Extract response text from Gemini API response
     */
    protected function extractResponse(array $responseData): string
    {
        if (!isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
            throw new Exception('Invalid API response structure');
        }
        return $responseData['candidates'][0]['content']['parts'][0]['text'];
    }

    /**
     * Start a new chat session
     */
    public function startSession(string $systemPrompt = ''): array
    {
        return [
            'id' => uniqid('session_', true),
            'created_at' => now()->toIso8601String(),
            'system_prompt' => $systemPrompt,
            'messages' => [],
        ];
    }

    /**
     * Add a message to an existing session
     */
    public function addMessageToSession(array $session, string $role, string $content): array
    {
        $session['messages'][] = [
            'role' => $role,
            'content' => $content,
            'timestamp' => now()->toIso8601String(),
        ];
        return $session;
    }

    /**
     * Build context-aware prompt with student data
     */
    protected function buildPrompt(string $userMessage): string
    {
        $studentContext = "";

        $user = $this->user();
        if ($user && $user->isStudent()) {
            $student = $user->student;
            if ($student) {
                $studentContext .= "STUDENT DATA FOR REFERENCE:\n";
                $studentContext .= "Name: {$user->name}\n";
                $studentContext .= "Enrollment Number: {$student->enrollment_number}\n";

                $courses = $student->enrollments()->with('course')->get();
                if ($courses->isNotEmpty()) {
                    $courseList = $courses->map(fn($e) => $e->course->title)->implode(", ");
                    $studentContext .= "Courses: {$courseList}\n";
                }

                $grades = $student->grades()->with('course')->get();
                if ($grades->isNotEmpty()) {
                    $studentContext .= "Grades:\n";
                    foreach ($grades as $grade) {
                        $studentContext .= "  - {$grade->course->title}: {$grade->letter_grade} ({$grade->score}%)\n";
                    }

                    $total = $grades->sum(fn($g) => $g->score ? ($g->score / 100) * 4.0 : 0);
                    $gpa = $grades->count() > 0 ? round($total / $grades->count(), 2) : 0;
                    $studentContext .= "GPA: {$gpa}\n";
                }
                $studentContext .= "\n";
            }
        }

        $prompt = "You are a friendly academic assistant for a university. You are having a natural conversation with a student.\n\n";
        $prompt .= $studentContext;
        $prompt .= "IMPORTANT INSTRUCTIONS:\n";
        $prompt .= "1. Be natural and conversational - talk like a helpful friend\n";
        $prompt .= "2. If the student just greets you (hi, hello, hey, etc), respond with a simple greeting like 'Hi! How can I help you today?' - don't dump all their information\n";
        $prompt .= "3. Only provide their personal academic data (courses, grades, GPA) when they ask for it\n";
        $prompt .= "4. Answer questions exactly as they asked - don't add extra information they didn't request\n";
        $prompt .= "5. After answering a specific request, always ask 'Is there anything else I can help you with?' to keep the conversation going\n";
        $prompt .= "6. Keep responses concise and friendly\n\n";
        $prompt .= "Student's message: {$userMessage}\n\n";
        $prompt .= "Respond naturally and conversationally:";

        return $prompt;
    }

    public function sendMessage(string $message): string
    {
        if (empty($this->apiKey)) {
            throw new Exception('API key is not configured');
        }

        $prompt = $this->buildPrompt($message);

        $url = "{$this->apiUrl}/{$this->model}:generateContent";

        $response = Http::timeout(60)
            ->withHeaders([
                'Content-Type' => 'application/json',
                'X-goog-api-key' => $this->apiKey,
            ])
            ->post($url, [
                'contents' => [[
                    'parts' => [['text' => $prompt]]
                ]]
            ]);

        if ($response->failed()) {
            throw new Exception('Gemini API error: ' . $response->body());
        }

        $data = $response->json();

        if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
            throw new Exception('Invalid API response');
        }

        return $data['candidates'][0]['content']['parts'][0]['text'];
    }
}