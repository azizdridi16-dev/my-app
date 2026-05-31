<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use App\Models\User;

class ChatService
{
    protected string $apiKey;
    protected string $apiUrl;
    protected string $model;
    protected ?User $user;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');
        $this->apiUrl = config('services.gemini.api_url', 'https://generativelanguage.googleapis.com/v1beta/models');
        $this->model = config('services.gemini.model', 'gemini-flash-latest');
        $this->user = auth()->user();
    }

    /**
     * Build context-aware prompt with student data
     */
    protected function buildPrompt(string $userMessage): string
    {
        $studentContext = "";

        if ($this->user && $this->user->isStudent()) {
            $student = $this->user->student;
            if ($student) {
                // Build data in a compact format for reference
                $studentContext .= "STUDENT DATA FOR REFERENCE:\n";
                $studentContext .= "Name: {$this->user->name}\n";
                $studentContext .= "Enrollment Number: {$student->enrollment_number}\n";

                // Add enrolled courses
                $courses = $student->enrollments()->with('course')->get();
                if ($courses->isNotEmpty()) {
                    $studentContext .= "Courses: ";
                    $courseList = $courses->map(fn($e) => $e->course->title)->implode(", ");
                    $studentContext .= $courseList . "\n";
                }

                // Add grades
                $grades = $student->grades()->with('course')->get();
                if ($grades->isNotEmpty()) {
                    $studentContext .= "Grades:\n";
                    foreach ($grades as $grade) {
                        $studentContext .= "  - {$grade->course->title}: {$grade->letter_grade} ({$grade->score}%)\n";
                    }

                    // Calculate GPA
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
            throw new Exception('API key not configured');
        }

        // Build context-aware prompt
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
            throw new Exception('API Error: ' . $response->body());
        }

        $data = $response->json();

        if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
            throw new Exception('Invalid API response');
        }

        return $data['candidates'][0]['content']['parts'][0]['text'];
    }
}