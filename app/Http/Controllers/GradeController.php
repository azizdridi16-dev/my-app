<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class GradeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * List grades for authenticated user
     */
    public function index(): JsonResponse
    {
        try {
            $user = Auth::user();

            if ($user->isStudent()) {
                $grades = $user->student->grades()->with('course')->get();
            } elseif ($user->isTeacher()) {
                $grades = Grade::whereHas('course', fn($q) => $q->where('teacher_id', $user->teacher->id))
                    ->with('student.user', 'course')
                    ->get();
            } elseif ($user->isAdmin()) {
                $grades = Grade::with('student.user', 'course')->get();
            } else {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            return response()->json([
                'success' => true,
                'data' => $grades->map(fn($grade) => [
                    'id' => $grade->id,
                    'student' => $grade->student->user->name,
                    'course' => $grade->course->title,
                    'score' => $grade->score,
                    'letter_grade' => $grade->letter_grade,
                    'created_at' => $grade->created_at->format('Y-m-d'),
                ]),
            ]);
        } catch (\Exception $e) {
            Log::error('GradeController index error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to load grades'], 500);
        }
    }

    /**
     * Create or update a grade
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher() && !$user->isAdmin()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $validator = Validator::make($request->all(), [
                'student_id' => 'required|exists:students,id',
                'course_id' => 'required|exists:courses,id',
                'score' => 'required|numeric|between:0,100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            // If teacher, verify they teach this course
            if ($user->isTeacher()) {
                $course = Course::findOrFail($request->course_id);
                if ($course->teacher_id !== $user->teacher->id) {
                    return response()->json(['message' => 'You cannot grade this course'], 403);
                }
            }

            $letterGrade = $this->calculateLetterGrade($request->score);

            $grade = Grade::updateOrCreate(
                [
                    'student_id' => $request->student_id,
                    'course_id' => $request->course_id,
                ],
                [
                    'score' => $request->score,
                    'letter_grade' => $letterGrade,
                ]
            );

            // Update student GPA
            $student = $grade->student;
            $student->updateGPA();

            return response()->json([
                'success' => true,
                'message' => 'Grade saved successfully',
                'data' => [
                    'id' => $grade->id,
                    'score' => $grade->score,
                    'letter_grade' => $grade->letter_grade,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('GradeController store error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to save grade'], 500);
        }
    }

    /**
     * Get a specific grade
     */
    public function show(Grade $grade): JsonResponse
    {
        try {
            $user = Auth::user();

            // Check authorization
            if ($user->isStudent() && $grade->student_id !== $user->student->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            if ($user->isTeacher() && $grade->course->teacher_id !== $user->teacher->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $grade->id,
                    'student' => $grade->student->user->name,
                    'course' => $grade->course->title,
                    'score' => $grade->score,
                    'letter_grade' => $grade->letter_grade,
                    'created_at' => $grade->created_at->format('Y-m-d'),
                    'updated_at' => $grade->updated_at->format('Y-m-d H:i:s'),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('GradeController show error: ' . $e->getMessage());
            return response()->json(['message' => 'Grade not found'], 404);
        }
    }

    /**
     * Update a grade
     */
    public function update(Request $request, Grade $grade): JsonResponse
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher() && !$user->isAdmin()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            if ($user->isTeacher() && $grade->course->teacher_id !== $user->teacher->id) {
                return response()->json(['message' => 'You cannot modify this grade'], 403);
            }

            $validator = Validator::make($request->all(), [
                'score' => 'required|numeric|between:0,100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $letterGrade = $this->calculateLetterGrade($request->score);

            $grade->update([
                'score' => $request->score,
                'letter_grade' => $letterGrade,
            ]);

            // Update student GPA
            $grade->student->updateGPA();

            return response()->json([
                'success' => true,
                'message' => 'Grade updated successfully',
                'data' => $grade,
            ]);
        } catch (\Exception $e) {
            Log::error('GradeController update error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to update grade'], 500);
        }
    }

    /**
     * Delete a grade
     */
    public function destroy(Grade $grade): JsonResponse
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher() && !$user->isAdmin()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            if ($user->isTeacher() && $grade->course->teacher_id !== $user->teacher->id) {
                return response()->json(['message' => 'You cannot delete this grade'], 403);
            }

            $student = $grade->student;
            $grade->delete();

            // Update student GPA
            $student->updateGPA();

            return response()->json([
                'success' => true,
                'message' => 'Grade deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('GradeController destroy error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to delete grade'], 500);
        }
    }

    /**
     * Calculate letter grade
     */
    private function calculateLetterGrade(float $score): string
    {
        if ($score >= 90) return 'A';
        if ($score >= 80) return 'B';
        if ($score >= 70) return 'C';
        if ($score >= 60) return 'D';
        return 'F';
    }
}
