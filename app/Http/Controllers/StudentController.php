<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Assignment;
use App\Models\ChatHistory;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class StudentController extends Controller
{
    protected ChatService $chatService;

    public function __construct(ChatService $chatService)
    {
        $this->middleware('auth');
        $this->chatService = $chatService;
    }

    /**
     * Student dashboard with overview
     */
    public function dashboard(): JsonResponse
    {
        $user = Auth::user();
        $student = $user->student;

        $courses = $student->enrollments()->with('course')->get();
        $grades = $student->grades()->with('course')->latest()->limit(5)->get();
        $gpa = $this->calculateGPA($student);
        $assignments = Assignment::whereIn('course_id', $student->enrollments()->pluck('course_id'))->latest()->limit(5)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => ['name' => $user->name, 'email' => $user->email],
                'courses' => $courses->map(fn ($e) => [
                    'id' => $e->course->id,
                    'name' => $e->course->name,
                    'code' => $e->course->code,
                ]),
                'grades' => $grades->map(fn ($g) => [
                    'id' => $g->id,
                    'score' => $g->score,
                    'letter_grade' => $g->letter_grade,
                    'course' => $g->course->name ?? null,
                ]),
                'gpa' => $gpa,
                'assignments' => $assignments,
            ],
        ]);
    }

    /**
     * Get enrolled courses
     */
    public function courses(): JsonResponse
    {
        $user = Auth::user();
        $student = $user->student;
        $enrollments = $student->enrollments()->with('course')->get();

        return response()->json([
            'success' => true,
            'data' => $enrollments->map(fn ($e) => [
                'id' => $e->course->id,
                'name' => $e->course->name,
                'code' => $e->course->code,
            ]),
        ]);
    }

    /**
     * Get grades and GPA
     */
    public function grades(): JsonResponse
    {
        $user = Auth::user();
        $student = $user->student;
        $grades = $student->grades()->with('course')->get();

        return response()->json([
            'success' => true,
            'data' => $grades->map(fn ($g) => [
                'id' => $g->id,
                'score' => $g->score,
                'letter_grade' => $g->letter_grade,
                'course' => $g->course->name ?? null,
            ]),
        ]);
    }

    /**
     * Get assignments
     */
    public function assignments(): JsonResponse
    {
        $user = Auth::user();
        $student = $user->student;
        
        $courseIds = $student->enrollments()->pluck('course_id');
        $assignments = Assignment::whereIn('course_id', $courseIds)
            ->with('course')
            ->orderBy('due_date', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $assignments,
        ]);
    }

    /**
     * Submit assignment
     */
    public function submitAssignment(Request $request, Assignment $assignment)
    {
        $request->validate([
            'submission_text' => 'required|string',
            'attachment' => 'nullable|file|max:10240',
        ]);

        try {
            $submission = [
                'student_id' => Auth::user()->student->id,
                'assignment_id' => $assignment->id,
                'submission_text' => $request->submission_text,
                'submitted_at' => now(),
                'status' => 'submitted',
            ];

            // Save file if uploaded
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $path = $file->store('assignments', 'public');
                $submission['attachment_path'] = $path;
            }

            // Save submission (in real app, would be a Submission model)
            Log::info('Assignment submitted', $submission);

            return back()->with('success', 'Assignment submitted successfully!');
        } catch (\Exception $e) {
            Log::error('Assignment submission error: ' . $e->getMessage());
            return back()->with('error', 'Failed to submit assignment');
        }
    }

    /**
     * Calculate GPA from grades
     */
    protected function calculateGPA($student): float
    {
        $grades = $student->grades;

        if ($grades->isEmpty()) {
            return 0.0;
        }

        $total = 0;
        $count = 0;

        foreach ($grades as $grade) {
            if ($grade->score !== null) {
                $gpa = ($grade->score / 100) * 4.0;
                $total += $gpa;
                $count++;
            }
        }

        return $count > 0 ? round($total / $count, 2) : 0.0;
    }
}
