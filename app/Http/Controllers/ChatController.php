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
        // Check message length before validation for 400 status
        if ($request->has('message') && strlen($request->message) > 5000) {
            return response()->json([
                'success' => false,
                'message' => 'Message is too long',
                'error' => 'Message must not exceed 5000 characters',
            ], 400);
        }

        // Validate request (throws ValidationException on failure → 422)
        $validated = $request->validate([
            'message' => 'required|string|max:5000|min:1',
        ]);

        $userMessage = $validated['message'];

        try {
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
        $user = request()->user();
        $histories = \App\Models\ChatHistory::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn ($h) => [
                'id' => $h->id,
                'message' => $h->message,
                'response' => $h->response,
                'context_data' => $h->context_data,
                'status' => $h->status,
                'created_at' => $h->created_at,
            ]);

        return response()->json([
            'success' => true,
            'data' => $histories,
        ]);
    }
}