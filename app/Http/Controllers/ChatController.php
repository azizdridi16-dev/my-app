<?php

namespace App\Http\Controllers;

use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    protected ChatService $chatService;

    public function __construct()
    {
        // Instantiate ChatService directly to ensure fresh config load
        $this->chatService = app(ChatService::class);
    }

    /**
     * Store a new chat message
     */
    public function store(Request $request): JsonResponse
    {
        try {
            // Validate request
            $validated = $request->validate([
                'message' => 'required|string|max:5000|min:1',
            ]);

            $userMessage = $validated['message'];
            Log::info('ChatController: Processing message', [
                'message' => $userMessage,
                'api_key_set' => !empty(config('services.gemini.api_key')),
                'model' => config('services.gemini.model'),
            ]);

            // Send message to Gemini via ChatService
            $reply = $this->chatService->sendMessage($userMessage);

            Log::info('ChatController: Got reply from Gemini', [
                'reply' => substr($reply, 0, 200)
            ]);

            // Return success response
            return response()->json([
                'success' => true,
                'message' => $reply,
                'reply' => $reply,
            ], 200);

        } catch (\Exception $e) {

            // Log detailed error
            Log::error('ChatController Error', [
                'message' => $e->getMessage(),
                'exception' => class_basename($e),
                'api_key_exists' => !empty(getenv('GEMINI_API_KEY')),
                'model' => config('services.gemini.model'),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Return error response
            return response()->json([
                'success' => false,
                'message' => 'Failed to connect to AI service',
                'reply' => 'Error: ' . (config('app.debug') ? $e->getMessage() : 'Service unavailable'),
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Optional chat history endpoint
     */
    public function history(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [],
        ]);
    }
}