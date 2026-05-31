<?php
/*
$basePath = dirname(dirname(__FILE__));
$directories = [
    'app/Services',
    'app/Http/Requests',
    'app/Http/Middleware',
    'app/Policies',
];

foreach ($directories as $dir) {
    $fullPath = $basePath . '/' . $dir;
    if (!is_dir($fullPath)) {
        @mkdir($fullPath, 0755, true);
    }
}

// Create middleware files
$checkStudentRoleContent = <<<'PHP'
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckStudentRole
{
    
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user = auth()->user();

        if (!property_exists($user, 'role') || $user->role !== 'student') {
            return response()->json(['message' => 'Forbidden: Student role required'], 403);
        }

        return $next($request);
    }
}
PHP;

$checkTeacherRoleContent = <<<'PHP'
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckTeacherRole
{
    
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user = auth()->user();

        if (!property_exists($user, 'role') || $user->role !== 'teacher') {
            return response()->json(['message' => 'Forbidden: Teacher role required'], 403);
        }

        return $next($request);
    }
}
PHP;

$checkAdminRoleContent = <<<'PHP'
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckAdminRole
{
    
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user = auth()->user();

        if (!property_exists($user, 'role') || $user->role !== 'admin') {
            return response()->json(['message' => 'Forbidden: Admin role required'], 403);
        }

        return $next($request);
    }
}
PHP;

$chatServiceContent = <<<'PHP'
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Exception;

class ChatService
{
    protected $apiKey;
    protected $apiUrl;
    protected $model;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');
        $this->apiUrl = config('services.gemini.api_url', 'https://generativelanguage.googleapis.com/v1beta/models');
        $this->model = config('services.gemini.model', 'gemini-pro');
    }

    
    public function sendMessage(string $message, array $context = []): string
    {
        if (!$this->apiKey) {
            throw new Exception('Gemini API key is not configured');
        }

        try {
            $contents = $this->buildContents($message, $context);

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post(
                "{$this->apiUrl}/{$this->model}:generateContent",
                [
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.7,
                        'topK' => 40,
                        'topP' => 0.95,
                        'maxOutputTokens' => 1024,
                    ],
                ],
                ['key' => $this->apiKey]
            );

            if ($response->failed()) {
                throw new Exception("Gemini API error: {$response->status()} - {$response->body()}");
            }

            return $this->extractResponse($response->json());
        } catch (Exception $e) {
            throw $e;
        }
    }

   
    protected function buildContents(string $message, array $context = []): array
    {
        $contents = [];

        // Add conversation history if provided
        if (!empty($context)) {
            foreach ($context as $item) {
                if (isset($item['role'], $item['content'])) {
                    $contents[] = [
                        'role' => $item['role'],
                        'parts' => [
                            ['text' => $item['content']]
                        ]
                    ];
                }
            }
        }

        // Add current user message
        $contents[] = [
            'role' => 'user',
            'parts' => [
                ['text' => $message]
            ]
        ];

        return $contents;
    }

   
    protected function extractResponse(array $responseData): string
    {
        if (!isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
            throw new Exception('Invalid response format from Gemini API');
        }

        return $responseData['candidates'][0]['content']['parts'][0]['text'];
    }

  
    public function startSession(string $systemPrompt = ''): array
    {
        return [
            'id' => uniqid('chat_', true),
            'created_at' => now()->toIso8601String(),
            'system_prompt' => $systemPrompt,
            'messages' => [],
        ];
    }

   
    public function addMessageToSession(array $session, string $role, string $content): array
    {
        $session['messages'][] = [
            'role' => $role,
            'content' => $content,
            'timestamp' => now()->toIso8601String(),
        ];

        return $session;
    }
}
PHP;

// Create the files
$middlewareDir = $basePath . '/app/Http/Middleware';
$servicesDir = $basePath . '/app/Services';

@file_put_contents($middlewareDir . '/CheckStudentRole.php', $checkStudentRoleContent);
@file_put_contents($middlewareDir . '/CheckTeacherRole.php', $checkTeacherRoleContent);
@file_put_contents($middlewareDir . '/CheckAdminRole.php', $checkAdminRoleContent);
@file_put_contents($servicesDir . '/ChatService.php', $chatServiceContent);
*/