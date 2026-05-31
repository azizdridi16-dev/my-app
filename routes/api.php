<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\GradeController;

Route::middleware(['auth'])->group(function () {
    // Chat endpoints
    Route::post('/chatbot', [ChatController::class, 'store']);
    Route::get('/chatbot/history', [ChatController::class, 'history']);
    Route::get('/chatbot/{chatHistory}', [ChatController::class, 'show']);
    Route::delete('/chatbot/{chatHistory}', [ChatController::class, 'destroy']);

    // Student endpoints
    Route::middleware('check.student.role')->group(function () {
        Route::get('/student/dashboard', [StudentController::class, 'dashboard']);
        Route::get('/student/courses', [StudentController::class, 'courses']);
        Route::get('/student/grades', [StudentController::class, 'grades']);
    });

    // Teacher endpoints
    Route::middleware('check.teacher.role')->group(function () {
        Route::get('/teacher/dashboard', [TeacherController::class, 'dashboard']);
        Route::get('/teacher/courses', [TeacherController::class, 'courses']);
        Route::get('/teacher/courses/{course}/students', [TeacherController::class, 'courseStudents']);
        Route::post('/teacher/grades', [TeacherController::class, 'enterGrades']);
    });

    // Admin endpoints
    Route::middleware('check.admin.role')->group(function () {
        Route::get('/admin/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/admin/users', [AdminController::class, 'listUsers']);
        Route::post('/admin/users', [AdminController::class, 'createUser']);
        Route::put('/admin/users/{user}', [AdminController::class, 'updateUser']);
        Route::delete('/admin/users/{user}', [AdminController::class, 'deleteUser']);
    });

    // Course endpoints (available to all authenticated users)
    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{course}', [CourseController::class, 'show']);
    Route::post('/courses/{course}/enroll', [CourseController::class, 'enroll']);

    // Course management (admin only)
    Route::middleware('check.admin.role')->group(function () {
        Route::post('/courses', [CourseController::class, 'store']);
        Route::put('/courses/{course}', [CourseController::class, 'update']);
        Route::delete('/courses/{course}', [CourseController::class, 'destroy']);
    });

    // Grade endpoints (available to teachers and admin)
    Route::get('/grades', [GradeController::class, 'index']);
    Route::get('/grades/{grade}', [GradeController::class, 'show']);
    Route::post('/grades', [GradeController::class, 'store']);
    Route::put('/grades/{grade}', [GradeController::class, 'update']);
    Route::delete('/grades/{grade}', [GradeController::class, 'destroy']);
});

// Public endpoints
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Debug endpoint (remove in production!)
Route::get('/debug-gemini', function () {
    return response()->json([
        'env_model' => config('services.gemini.model'),
        'env_key' => config('services.gemini.api_key') ? substr(config('services.gemini.api_key'), 0, 10) . '...' : 'NOT SET',
        'env_key_full_length' => strlen(config('services.gemini.api_key') ?? ''),
        'config_url' => config('services.gemini.api_url'),
        'env_function' => env('GEMINI_API_KEY') ? 'SET' : 'NOT SET',
        'file_exists' => file_exists(base_path('.env')) ? 'YES' : 'NO',
        'debug_mode' => config('app.debug'),
    ]);
});

// Debug ChatService directly
Route::middleware(['auth'])->get('/debug-chat-service', function () {
    try {
        $service = app(\App\Services\ChatService::class);
        
        // Use reflection to get protected properties
        $reflection = new ReflectionClass($service);
        $apiKeyProperty = $reflection->getProperty('apiKey');
        $apiKeyProperty->setAccessible(true);
        $modelProperty = $reflection->getProperty('model');
        $modelProperty->setAccessible(true);
        
        return response()->json([
            'api_key_set' => !empty($apiKeyProperty->getValue($service)),
            'api_key_length' => strlen($apiKeyProperty->getValue($service) ?? ''),
            'api_key_first_10' => substr($apiKeyProperty->getValue($service), 0, 10),
            'model' => $modelProperty->getValue($service),
            'status' => 'ChatService loaded successfully',
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
        ], 500);
    }
});
