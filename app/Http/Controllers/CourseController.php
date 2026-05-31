<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CourseController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * List all courses
     */
    public function index(): JsonResponse
    {
        try {
            $courses = Course::with('teacher.user')->get();

            return response()->json([
                'success' => true,
                'data' => $courses->map(fn($course) => [
                    'id' => $course->id,
                    'code' => $course->course_code,
                    'title' => $course->title,
                    'description' => $course->description,
                    'credits' => $course->credits,
                    'teacher' => $course->teacher?->user?->name,
                    'student_count' => $course->enrollments()->where('status', 'active')->count(),
                ]),
            ]);
        } catch (\Exception $e) {
            Log::error('CourseController index error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to load courses'], 500);
        }
    }

    /**
     * Get a specific course
     */
    public function show(Course $course): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $course->id,
                    'code' => $course->course_code,
                    'title' => $course->title,
                    'description' => $course->description,
                    'credits' => $course->credits,
                    'teacher' => $course->teacher?->user?->name,
                    'created_at' => $course->created_at->format('Y-m-d'),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('CourseController show error: ' . $e->getMessage());
            return response()->json(['message' => 'Course not found'], 404);
        }
    }

    /**
     * Create a course (admin only)
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $validator = Validator::make($request->all(), [
                'course_code' => 'required|string|unique:courses',
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'credits' => 'required|integer|between:1,6',
                'teacher_id' => 'required|exists:teachers,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $course = Course::create($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Course created successfully',
                'data' => $course,
            ], 201);
        } catch (\Exception $e) {
            Log::error('CourseController store error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to create course'], 500);
        }
    }

    /**
     * Update a course (admin only)
     */
    public function update(Request $request, Course $course): JsonResponse
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $validator = Validator::make($request->all(), [
                'title' => 'string|max:255',
                'description' => 'nullable|string',
                'credits' => 'integer|between:1,6',
                'teacher_id' => 'exists:teachers,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $course->update($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Course updated successfully',
                'data' => $course,
            ]);
        } catch (\Exception $e) {
            Log::error('CourseController update error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to update course'], 500);
        }
    }

    /**
     * Delete a course (admin only)
     */
    public function destroy(Course $course): JsonResponse
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $course->delete();

            return response()->json([
                'success' => true,
                'message' => 'Course deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('CourseController destroy error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to delete course'], 500);
        }
    }

    /**
     * Enroll a student in a course
     */
    public function enroll(Request $request, Course $course): JsonResponse
    {
        try {
            $user = Auth::user();

            if (!$user->isStudent()) {
                return response()->json(['message' => 'Only students can enroll'], 403);
            }

            $student = $user->student;

            $existingEnrollment = Enrollment::where([
                'student_id' => $student->id,
                'course_id' => $course->id,
            ])->first();

            if ($existingEnrollment) {
                return response()->json(['message' => 'Already enrolled in this course'], 400);
            }

            $enrollment = Enrollment::create([
                'student_id' => $student->id,
                'course_id' => $course->id,
                'status' => 'active',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Enrolled successfully',
                'data' => $enrollment,
            ], 201);
        } catch (\Exception $e) {
            Log::error('CourseController enroll error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to enroll'], 500);
        }
    }
}
