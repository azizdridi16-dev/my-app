<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Course;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Role;
use App\Models\Enrollment;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show admin dashboard with system statistics
     */
    public function dashboard()
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                Log::warning("Unauthorized dashboard access attempt by user {$user->id}");
                return redirect()->route('home')->with('error', 'Unauthorized access');
            }

            $stats = [
                'total_users' => User::count(),
                'total_students' => User::whereHas('role', fn($q) => $q->where('name', 'student'))->count(),
                'total_teachers' => User::whereHas('role', fn($q) => $q->where('name', 'teacher'))->count(),
                'total_courses' => Course::count(),
                'total_enrollments' => Enrollment::where('status', 'active')->count(),
                'total_grades' => Grade::count(),
                'average_class_size' => $this->getAverageClassSize(),
            ];

            $recentUsers = User::with('role')->latest()->limit(10)->get();
            $recentCourses = Course::with('teacher.user')->latest()->limit(10)->get();

            Log::info("Admin dashboard accessed by admin_id: {$user->id}");

            return view('admin.dashboard', [
                'stats' => $stats,
                'recentUsers' => $recentUsers,
                'recentCourses' => $recentCourses,
            ]);
        } catch (\Exception $e) {
            Log::error('AdminController dashboard error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('home')->with('error', 'Failed to load dashboard');
        }
    }

    /**
     * List all users with filtering and search
     */
    public function users(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                Log::warning("Unauthorized users list access attempt by user {$user->id}");
                return redirect()->route('admin.dashboard')->with('error', 'Unauthorized access');
            }

            $query = User::with('role');

            // Filter by role
            if ($request->filled('role')) {
                $query->whereHas('role', fn($q) => $q->where('name', $request->role));
            }

            // Search by name or email
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(fn($q) =>
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                );
            }

            // Sort
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            $users = $query->paginate(20);
            $roles = Role::all();

            Log::info("Users list accessed by admin_id: {$user->id}");

            return view('admin.users.index', [
                'users' => $users,
                'roles' => $roles,
                'filters' => $request->only(['role', 'search', 'sort_by', 'sort_order']),
            ]);
        } catch (\Exception $e) {
            Log::error('AdminController users error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('admin.dashboard')->with('error', 'Failed to load users');
        }
    }

    /**
     * Show create user form
     */
    public function createUserForm()
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                Log::warning("Unauthorized create user form access by user {$user->id}");
                return redirect()->route('admin.users')->with('error', 'Unauthorized access');
            }

            $roles = Role::all();

            return view('admin.users.create', ['roles' => $roles]);
        } catch (\Exception $e) {
            Log::error('AdminController createUserForm error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('admin.users')->with('error', 'Failed to load form');
        }
    }

    /**
     * Store a new user
     */
    public function storeUser(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                Log::warning("Unauthorized user creation attempt by user {$user->id}");
                return redirect()->route('admin.users')->with('error', 'Unauthorized access');
            }

            $validated = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:8|confirmed',
                'phone' => 'nullable|string|max:20',
                'bio' => 'nullable|string|max:1000',
                'role_id' => 'required|exists:roles,id',
            ]);

            if ($validated->fails()) {
                return redirect()->back()
                    ->withErrors($validated)
                    ->withInput();
            }

            $newUser = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'bio' => $request->bio,
                'role_id' => $request->role_id,
            ]);

            Log::info("User created: {$newUser->id} by admin_id: {$user->id}");

            return redirect()->route('admin.users')
                ->with('success', "User '{$newUser->name}' created successfully");
        } catch (\Exception $e) {
            Log::error('AdminController storeUser error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->with('error', 'Failed to create user')
                ->withInput();
        }
    }

    /**
     * Show edit user form
     */
    public function editUserForm(User $user)
    {
        try {
            $authUser = Auth::user();

            if (!$authUser->isAdmin()) {
                Log::warning("Unauthorized edit user form access by user {$authUser->id}");
                return redirect()->route('admin.users')->with('error', 'Unauthorized access');
            }

            $roles = Role::all();

            return view('admin.users.edit', ['user' => $user, 'roles' => $roles]);
        } catch (\Exception $e) {
            Log::error('AdminController editUserForm error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('admin.users')->with('error', 'Failed to load form');
        }
    }

    /**
     * Update an existing user
     */
    public function updateUser(Request $request, User $user)
    {
        try {
            $authUser = Auth::user();

            if (!$authUser->isAdmin()) {
                Log::warning("Unauthorized user update attempt by user {$authUser->id}");
                return redirect()->route('admin.users')->with('error', 'Unauthorized access');
            }

            $validated = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,' . $user->id,
                'phone' => 'nullable|string|max:20',
                'bio' => 'nullable|string|max:1000',
                'role_id' => 'required|exists:roles,id',
            ]);

            if ($validated->fails()) {
                return redirect()->back()
                    ->withErrors($validated)
                    ->withInput();
            }

            $oldName = $user->name;
            $user->update($request->only(['name', 'email', 'phone', 'bio', 'role_id']));

            Log::info("User updated: {$user->id} by admin_id: {$authUser->id}");

            return redirect()->route('admin.users')
                ->with('success', "User '{$oldName}' updated successfully");
        } catch (\Exception $e) {
            Log::error('AdminController updateUser error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->with('error', 'Failed to update user')
                ->withInput();
        }
    }

    /**
     * Delete a user
     */
    public function deleteUser(User $user)
    {
        try {
            $authUser = Auth::user();

            if (!$authUser->isAdmin()) {
                Log::warning("Unauthorized user deletion attempt by user {$authUser->id}");
                return redirect()->route('admin.users')->with('error', 'Unauthorized access');
            }

            if ($user->id === $authUser->id) {
                return redirect()->route('admin.users')->with('error', 'Cannot delete your own account');
            }

            $userName = $user->name;
            $user->delete();

            Log::info("User deleted: {$user->id} by admin_id: {$authUser->id}");

            return redirect()->route('admin.users')
                ->with('success', "User '{$userName}' deleted successfully");
        } catch (\Exception $e) {
            Log::error('AdminController deleteUser error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()->with('error', 'Failed to delete user');
        }
    }

    /**
     * List all courses
     */
    public function courses(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                Log::warning("Unauthorized courses list access attempt by user {$user->id}");
                return redirect()->route('admin.dashboard')->with('error', 'Unauthorized access');
            }

            $query = Course::with('teacher.user');

            // Filter by teacher
            if ($request->filled('teacher_id')) {
                $query->where('teacher_id', $request->teacher_id);
            }

            // Search by code or name
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(fn($q) =>
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                );
            }

            // Sort
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            $courses = $query->paginate(20);
            $teachers = Teacher::with('user')->get();

            Log::info("Courses list accessed by admin_id: {$user->id}");

            return view('admin.courses.index', [
                'courses' => $courses,
                'teachers' => $teachers,
                'filters' => $request->only(['teacher_id', 'search', 'sort_by', 'sort_order']),
            ]);
        } catch (\Exception $e) {
            Log::error('AdminController courses error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('admin.dashboard')->with('error', 'Failed to load courses');
        }
    }

    /**
     * Show create course form
     */
    public function createCourseForm()
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                Log::warning("Unauthorized create course form access by user {$user->id}");
                return redirect()->route('admin.courses')->with('error', 'Unauthorized access');
            }

            $teachers = Teacher::with('user')->get();

            return view('admin.courses.create', ['teachers' => $teachers]);
        } catch (\Exception $e) {
            Log::error('AdminController createCourseForm error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('admin.courses')->with('error', 'Failed to load form');
        }
    }

    /**
     * Store a new system-wide course
     */
    public function storeCourse(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                Log::warning("Unauthorized course creation attempt by user {$user->id}");
                return redirect()->route('admin.courses')->with('error', 'Unauthorized access');
            }

            $validated = Validator::make($request->all(), [
                'code' => 'required|string|max:20|unique:courses,code',
                'name' => 'required|string|max:255',
                'description' => 'nullable|string|max:1000',
                'credits' => 'required|integer|between:1,6',
                'semester' => 'required|string|max:20',
                'teacher_id' => 'required|exists:teachers,id',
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
                'teacher_id' => $request->teacher_id,
                'max_students' => $request->max_students,
            ]);

            Log::info("Course created: {$course->id} by admin_id: {$user->id}");

            return redirect()->route('admin.courses')
                ->with('success', "Course '{$course->name}' created successfully");
        } catch (\Exception $e) {
            Log::error('AdminController storeCourse error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->with('error', 'Failed to create course')
                ->withInput();
        }
    }

    /**
     * Show edit course form
     */
    public function editCourseForm(Course $course)
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                Log::warning("Unauthorized edit course form access by user {$user->id}");
                return redirect()->route('admin.courses')->with('error', 'Unauthorized access');
            }

            $teachers = Teacher::with('user')->get();

            return view('admin.courses.edit', ['course' => $course, 'teachers' => $teachers]);
        } catch (\Exception $e) {
            Log::error('AdminController editCourseForm error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('admin.courses')->with('error', 'Failed to load form');
        }
    }

    /**
     * Update an existing course
     */
    public function updateCourse(Request $request, Course $course)
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                Log::warning("Unauthorized course update attempt by user {$user->id}");
                return redirect()->route('admin.courses')->with('error', 'Unauthorized access');
            }

            $validated = Validator::make($request->all(), [
                'code' => 'required|string|max:20|unique:courses,code,' . $course->id,
                'name' => 'required|string|max:255',
                'description' => 'nullable|string|max:1000',
                'credits' => 'required|integer|between:1,6',
                'semester' => 'required|string|max:20',
                'teacher_id' => 'required|exists:teachers,id',
                'max_students' => 'nullable|integer|min:1',
            ]);

            if ($validated->fails()) {
                return redirect()->back()
                    ->withErrors($validated)
                    ->withInput();
            }

            $oldName = $course->name;
            $course->update($request->only(['code', 'name', 'description', 'credits', 'semester', 'teacher_id', 'max_students']));

            Log::info("Course updated: {$course->id} by admin_id: {$user->id}");

            return redirect()->route('admin.courses')
                ->with('success', "Course '{$oldName}' updated successfully");
        } catch (\Exception $e) {
            Log::error('AdminController updateCourse error: ' . $e->getMessage(), ['exception' => $e]);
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

            if (!$user->isAdmin()) {
                Log::warning("Unauthorized course deletion attempt by user {$user->id}");
                return redirect()->route('admin.courses')->with('error', 'Unauthorized access');
            }

            $courseName = $course->name;
            $course->delete();

            Log::info("Course deleted: {$course->id} by admin_id: {$user->id}");

            return redirect()->route('admin.courses')
                ->with('success', "Course '{$courseName}' deleted successfully");
        } catch (\Exception $e) {
            Log::error('AdminController deleteCourse error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()->with('error', 'Failed to delete course');
        }
    }

    /**
     * Assign or reassign teacher to course
     */
    public function assignTeacher(Request $request, Course $course)
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                Log::warning("Unauthorized teacher assignment attempt by user {$user->id}");
                return redirect()->route('admin.courses')->with('error', 'Unauthorized access');
            }

            $validated = Validator::make($request->all(), [
                'teacher_id' => 'required|exists:teachers,id',
            ]);

            if ($validated->fails()) {
                return redirect()->back()
                    ->withErrors($validated)
                    ->withInput();
            }

            $oldTeacherId = $course->teacher_id;
            $course->update(['teacher_id' => $request->teacher_id]);

            Log::info("Teacher assigned to course {$course->id} by admin_id: {$user->id}");

            return redirect()->route('admin.courses')
                ->with('success', "Teacher assigned to course '{$course->name}' successfully");
        } catch (\Exception $e) {
            Log::error('AdminController assignTeacher error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->with('error', 'Failed to assign teacher')
                ->withInput();
        }
    }

    /**
     * Show system analytics and statistics
     */
    public function statistics()
    {
        try {
            $user = Auth::user();

            if (!$user->isAdmin()) {
                Log::warning("Unauthorized statistics access attempt by user {$user->id}");
                return redirect()->route('admin.dashboard')->with('error', 'Unauthorized access');
            }

            // Overall statistics
            $stats = [
                'total_users' => User::count(),
                'total_students' => User::whereHas('role', fn($q) => $q->where('name', 'student'))->count(),
                'total_teachers' => User::whereHas('role', fn($q) => $q->where('name', 'teacher'))->count(),
                'total_courses' => Course::count(),
                'total_enrollments' => Enrollment::where('status', 'active')->count(),
                'total_grades' => Grade::count(),
                'average_class_size' => $this->getAverageClassSize(),
                'average_gpa' => $this->getAverageGPA(),
            ];

            // Course statistics
            $courseStats = [];
            $topCourses = Course::with(['enrollments', 'grades'])
                ->get()
                ->map(fn($course) => [
                    'code' => $course->code,
                    'name' => $course->name,
                    'enrolled_students' => $course->getEnrolledStudentsCount(),
                    'average_score' => $course->getAverageGrade(),
                ])
                ->sortByDesc('average_score')
                ->take(10);

            // User growth (last 30 days)
            $userGrowth = User::where('created_at', '>=', now()->subDays(30))
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->groupBy('date')
                ->get();

            // Grade distribution
            $gradeDistribution = [
                'A' => Grade::where('grade_letter', 'A')->count(),
                'B' => Grade::where('grade_letter', 'B')->count(),
                'C' => Grade::where('grade_letter', 'C')->count(),
                'D' => Grade::where('grade_letter', 'D')->count(),
                'F' => Grade::where('grade_letter', 'F')->count(),
            ];

            Log::info("Statistics page accessed by admin_id: {$user->id}");

            return view('admin.statistics', [
                'stats' => $stats,
                'topCourses' => $topCourses,
                'userGrowth' => $userGrowth,
                'gradeDistribution' => $gradeDistribution,
            ]);
        } catch (\Exception $e) {
            Log::error('AdminController statistics error: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('admin.dashboard')->with('error', 'Failed to load statistics');
        }
    }

    /**
     * Calculate average class size
     */
    private function getAverageClassSize(): float
    {
        $totalEnrollments = Enrollment::where('status', 'active')->count();
        $totalCourses = Course::count();

        if ($totalCourses === 0) {
            return 0;
        }

        return round($totalEnrollments / $totalCourses, 2);
    }

    /**
     * Calculate average GPA
     */
    private function getAverageGPA(): float
    {
        $students = Student::all();

        if ($students->isEmpty()) {
            return 0;
        }

        $totalGPA = $students->sum('gpa');
        return round($totalGPA / $students->count(), 2);
    }
}
