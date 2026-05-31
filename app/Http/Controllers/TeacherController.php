<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Grade;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class TeacherController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show teacher dashboard with courses and recent grades
     */
    public function dashboard()
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher()) {
                Log::warning("Unauthorized dashboard access attempt by user {$user->id}");
                return redirect()->route('home')->with('error', 'Unauthorized access');
            }

            $teacher = $user->teacher;
            if (!$teacher) {
                Log::error("Teacher record not found for user {$user->id}");
                return redirect()->route('home')->with('error', 'Teacher profile not found');
            }

            // Get teacher's courses with student count
            $courses = $teacher->courses()->with('enrollments')->get();
            
            // Calculate statistics
            $totalStudents = $courses->sum(fn($course) => $course->enrollments()->where('status', 'active')->count());
            $recentGrades = Grade::whereHas('course', fn($q) => $q->where('teacher_id', $teacher->id))
                ->with(['student.user', 'course'])
                ->latest()
                ->limit(10)
                ->get();

            $stats = [
                'total_courses' => $courses->count(),
                'total_students' => $totalStudents,
                'total_grades_recorded' => Grade::whereHas('course', fn($q) => $q->where('teacher_id', $teacher->id))->count(),
            ];

            Log::info("Teacher dashboard loaded for teacher_id: {$teacher->id}");

            return view('teacher.dashboard', [
                'teacher' => $teacher,
                'courses' => $courses,
                'recentGrades' => $recentGrades,
                'stats' => $stats,
            ]);
        } catch (\Exception $e) {
            Log::error('TeacherController dashboard error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('home')->with('error', 'Failed to load dashboard');
        }
    }

    /**
     * List all courses taught by teacher
     */
    public function courses()
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher()) {
                Log::warning("Unauthorized courses access attempt by user {$user->id}");
                return redirect()->route('teacher.dashboard')->with('error', 'Unauthorized access');
            }

            $courses = $user->teacher->courses()
                ->with('enrollments')
                ->paginate(15);

            Log::info("Teacher courses list accessed for teacher_id: {$user->teacher->id}");

            return view('teacher.courses.index', ['courses' => $courses]);
        } catch (\Exception $e) {
            Log::error('TeacherController courses error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('teacher.dashboard')->with('error', 'Failed to load courses');
        }
    }

    /**
     * Store a new course
     */
    public function storeCourse(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher()) {
                Log::warning("Unauthorized course creation attempt by user {$user->id}");
                return redirect()->route('teacher.courses')->with('error', 'Unauthorized access');
            }

            // Validate input
            $validated = Validator::make($request->all(), [
                'code' => 'required|string|max:20|unique:courses,code',
                'name' => 'required|string|max:255',
                'description' => 'nullable|string|max:1000',
                'credits' => 'required|integer|between:1,6',
                'semester' => 'required|string|max:20',
                'max_students' => 'nullable|integer|min:1',
            ]);

            if ($validated->fails()) {
                return redirect()->back()
                    ->withErrors($validated)
                    ->withInput();
            }

            $course = Course::create([
                'code' => $request->code,
                'name' => $request->name,
                'description' => $request->description,
                'credits' => $request->credits,
                'semester' => $request->semester,
                'teacher_id' => $user->teacher->id,
                'max_students' => $request->max_students,
            ]);

            Log::info("Course created: {$course->id} by teacher_id: {$user->teacher->id}");

            return redirect()->route('teacher.courses')
                ->with('success', "Course '{$course->name}' created successfully");
        } catch (\Exception $e) {
            Log::error('TeacherController storeCourse error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->with('error', 'Failed to create course')
                ->withInput();
        }
    }

    /**
     * Update an existing course
     */
    public function updateCourse(Request $request, Course $course)
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher()) {
                Log::warning("Unauthorized course update attempt by user {$user->id}");
                return redirect()->route('teacher.courses')->with('error', 'Unauthorized access');
            }

            // Check authorization
            if ($course->teacher_id !== $user->teacher->id) {
                Log::warning("Teacher {$user->teacher->id} attempted to update course {$course->id} they don't own");
                return redirect()->route('teacher.courses')->with('error', 'You cannot modify this course');
            }

            // Validate input
            $validated = Validator::make($request->all(), [
                'code' => 'required|string|max:20|unique:courses,code,' . $course->id,
                'name' => 'required|string|max:255',
                'description' => 'nullable|string|max:1000',
                'credits' => 'required|integer|between:1,6',
                'semester' => 'required|string|max:20',
                'max_students' => 'nullable|integer|min:1',
            ]);

            if ($validated->fails()) {
                return redirect()->back()
                    ->withErrors($validated)
                    ->withInput();
            }

            $oldName = $course->name;
            $course->update($request->only(['code', 'name', 'description', 'credits', 'semester', 'max_students']));

            Log::info("Course updated: {$course->id} by teacher_id: {$user->teacher->id}");

            return redirect()->route('teacher.courses')
                ->with('success', "Course '{$oldName}' updated successfully");
        } catch (\Exception $e) {
            Log::error('TeacherController updateCourse error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->with('error', 'Failed to update course')
                ->withInput();
        }
    }

    /**
     * Delete a course
     */
    public function deleteCourse(Course $course)
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher()) {
                Log::warning("Unauthorized course deletion attempt by user {$user->id}");
                return redirect()->route('teacher.courses')->with('error', 'Unauthorized access');
            }

            // Check authorization
            if ($course->teacher_id !== $user->teacher->id) {
                Log::warning("Teacher {$user->teacher->id} attempted to delete course {$course->id} they don't own");
                return redirect()->route('teacher.courses')->with('error', 'You cannot delete this course');
            }

            $courseName = $course->name;
            $course->delete();

            Log::info("Course deleted: {$course->id} by teacher_id: {$user->teacher->id}");

            return redirect()->route('teacher.courses')
                ->with('success', "Course '{$courseName}' deleted successfully");
        } catch (\Exception $e) {
            Log::error('TeacherController deleteCourse error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()->with('error', 'Failed to delete course');
        }
    }

    /**
     * List students in a specific course
     */
    public function students($courseId)
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher()) {
                Log::warning("Unauthorized students list access attempt by user {$user->id}");
                return redirect()->route('teacher.courses')->with('error', 'Unauthorized access');
            }

            $course = Course::findOrFail($courseId);

            // Check authorization
            if ($course->teacher_id !== $user->teacher->id) {
                Log::warning("Teacher {$user->teacher->id} attempted to view students for course {$course->id}");
                return redirect()->route('teacher.courses')->with('error', 'You cannot view students for this course');
            }

            $students = $course->enrollments()
                ->where('status', 'active')
                ->with(['student.user', 'student.grades'])
                ->paginate(20);

            Log::info("Students list accessed for course_id: {$courseId} by teacher_id: {$user->teacher->id}");

            return view('teacher.students.index', [
                'course' => $course,
                'students' => $students,
            ]);
        } catch (\Exception $e) {
            Log::error('TeacherController students error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('teacher.courses')->with('error', 'Failed to load students');
        }
    }

    /**
     * Enroll a student in a course
     */
    public function enrollStudent(Request $request, Course $course)
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher()) {
                Log::warning("Unauthorized student enrollment attempt by user {$user->id}");
                return redirect()->route('teacher.courses')->with('error', 'Unauthorized access');
            }

            // Check authorization
            if ($course->teacher_id !== $user->teacher->id) {
                Log::warning("Teacher {$user->teacher->id} attempted to enroll student in course {$course->id}");
                return redirect()->route('teacher.courses')->with('error', 'You cannot enroll students in this course');
            }

            $validated = Validator::make($request->all(), [
                'student_id' => 'required|exists:students,id',
            ]);

            if ($validated->fails()) {
                return redirect()->back()
                    ->withErrors($validated)
                    ->withInput();
            }

            $student = Student::findOrFail($request->student_id);

            // Check if already enrolled
            $existing = Enrollment::where('student_id', $student->id)
                ->where('course_id', $course->id)
                ->first();

            if ($existing) {
                return redirect()->back()->with('warning', 'Student is already enrolled in this course');
            }

            // Check max students limit
            if ($course->max_students && $course->getEnrolledStudentsCount() >= $course->max_students) {
                return redirect()->back()->with('error', 'Course is at maximum capacity');
            }

            Enrollment::create([
                'student_id' => $student->id,
                'course_id' => $course->id,
                'status' => 'active',
                'enrolled_at' => now(),
            ]);

            Log::info("Student {$student->id} enrolled in course {$course->id} by teacher_id: {$user->teacher->id}");

            return redirect()->back()
                ->with('success', "Student '{$student->user->name}' enrolled successfully");
        } catch (\Exception $e) {
            Log::error('TeacherController enrollStudent error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()->with('error', 'Failed to enroll student');
        }
    }

    /**
     * Show grading interface
     */
    public function grades($courseId)
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher()) {
                Log::warning("Unauthorized grades access attempt by user {$user->id}");
                return redirect()->route('teacher.dashboard')->with('error', 'Unauthorized access');
            }

            $course = Course::findOrFail($courseId);

            // Check authorization
            if ($course->teacher_id !== $user->teacher->id) {
                Log::warning("Teacher {$user->teacher->id} attempted to access grades for course {$course->id}");
                return redirect()->route('teacher.dashboard')->with('error', 'You cannot access grades for this course');
            }

            $enrollments = $course->enrollments()
                ->where('status', 'active')
                ->with(['student.user', 'student.grades'])
                ->get();

            $grades = Grade::where('course_id', $courseId)->get()->keyBy('student_id');

            Log::info("Grades page accessed for course_id: {$courseId} by teacher_id: {$user->teacher->id}");

            return view('teacher.grades.index', [
                'course' => $course,
                'enrollments' => $enrollments,
                'grades' => $grades,
            ]);
        } catch (\Exception $e) {
            Log::error('TeacherController grades error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('teacher.dashboard')->with('error', 'Failed to load grades');
        }
    }

    /**
     * Store a new grade
     */
    public function storeGrade(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher()) {
                Log::warning("Unauthorized grade creation attempt by user {$user->id}");
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            $validated = Validator::make($request->all(), [
                'student_id' => 'required|exists:students,id',
                'course_id' => 'required|exists:courses,id',
                'score' => 'required|numeric|between:0,100',
                'type' => 'nullable|string|in:midterm,final,quiz,assignment',
                'feedback' => 'nullable|string|max:1000',
            ]);

            if ($validated->fails()) {
                return response()->json(['success' => false, 'errors' => $validated->errors()], 422);
            }

            $course = Course::findOrFail($request->course_id);

            // Check authorization
            if ($course->teacher_id !== $user->teacher->id) {
                Log::warning("Teacher {$user->teacher->id} attempted to add grade for course {$course->id}");
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            $grade = Grade::create([
                'student_id' => $request->student_id,
                'course_id' => $request->course_id,
                'score' => $request->score,
                'type' => $request->type,
                'feedback' => $request->feedback,
                'teacher_id' => $user->teacher->id,
            ]);

            Log::info("Grade created for student {$request->student_id} in course {$request->course_id} by teacher_id: {$user->teacher->id}");

            return response()->json([
                'success' => true,
                'message' => 'Grade recorded successfully',
                'data' => $grade,
            ]);
        } catch (\Exception $e) {
            Log::error('TeacherController storeGrade error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['success' => false, 'message' => 'Failed to save grade'], 500);
        }
    }

    /**
     * Update an existing grade
     */
    public function updateGrade(Request $request, Grade $grade)
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher()) {
                Log::warning("Unauthorized grade update attempt by user {$user->id}");
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            $course = $grade->course;

            // Check authorization
            if ($course->teacher_id !== $user->teacher->id) {
                Log::warning("Teacher {$user->teacher->id} attempted to update grade {$grade->id}");
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            $validated = Validator::make($request->all(), [
                'score' => 'required|numeric|between:0,100',
                'type' => 'nullable|string|in:midterm,final,quiz,assignment',
                'feedback' => 'nullable|string|max:1000',
            ]);

            if ($validated->fails()) {
                return response()->json(['success' => false, 'errors' => $validated->errors()], 422);
            }

            $grade->update($request->only(['score', 'type', 'feedback']));

            Log::info("Grade {$grade->id} updated by teacher_id: {$user->teacher->id}");

            return response()->json([
                'success' => true,
                'message' => 'Grade updated successfully',
                'data' => $grade,
            ]);
        } catch (\Exception $e) {
            Log::error('TeacherController updateGrade error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['success' => false, 'message' => 'Failed to update grade'], 500);
        }
    }

    /**
     * Show analytics and class statistics
     */
    public function analytics($courseId)
    {
        try {
            $user = Auth::user();

            if (!$user->isTeacher()) {
                Log::warning("Unauthorized analytics access attempt by user {$user->id}");
                return redirect()->route('teacher.dashboard')->with('error', 'Unauthorized access');
            }

            $course = Course::findOrFail($courseId);

            // Check authorization
            if ($course->teacher_id !== $user->teacher->id) {
                Log::warning("Teacher {$user->teacher->id} attempted to access analytics for course {$course->id}");
                return redirect()->route('teacher.dashboard')->with('error', 'You cannot access analytics for this course');
            }

            // Get course statistics
            $enrolledStudents = $course->getEnrolledStudentsCount();
            $grades = $course->grades()->get();
            $averageGrade = $course->getAverageGrade();

            // Grade distribution
            $gradeDistribution = [
                'A' => $grades->where('grade_letter', 'A')->count(),
                'B' => $grades->where('grade_letter', 'B')->count(),
                'C' => $grades->where('grade_letter', 'C')->count(),
                'D' => $grades->where('grade_letter', 'D')->count(),
                'F' => $grades->where('grade_letter', 'F')->count(),
            ];

            // Score statistics
            $stats = [
                'enrolled_students' => $enrolledStudents,
                'total_grades' => $grades->count(),
                'average_score' => $averageGrade,
                'highest_score' => $grades->max('score') ?? 0,
                'lowest_score' => $grades->min('score') ?? 0,
                'passing_count' => $grades->where('score', '>=', 60)->count(),
                'failing_count' => $grades->where('score', '<', 60)->count(),
            ];

            Log::info("Analytics page accessed for course_id: {$courseId} by teacher_id: {$user->teacher->id}");

            return view('teacher.analytics.index', [
                'course' => $course,
                'stats' => $stats,
                'gradeDistribution' => $gradeDistribution,
            ]);
        } catch (\Exception $e) {
            Log::error('TeacherController analytics error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('teacher.dashboard')->with('error', 'Failed to load analytics');
        }
    }

    /**
     * Calculate letter grade from score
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
