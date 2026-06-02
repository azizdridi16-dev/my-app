<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;

Route::get('/debug-gemini', function () {
    return response()->json([
        'env_model' => env('GEMINI_API_MODEL'),
        'config_model' => Config::get('services.gemini.model'),
    ]);
});

// Public routes
Route::get('/', function () {
    if (Auth::check()) {
        $user = Auth::user();
        if ($user->isStudent()) {
            return redirect('/student-dashboard');
        } elseif ($user->isTeacher()) {
            return redirect('/teacher-dashboard');
        } elseif ($user->isAdmin()) {
            return redirect('/admin-dashboard');
        }
    }
    return view('dashboard');
});

Route::get('/login', function () {
    if (Auth::check()) {
        return redirect('/dashboard');
    }
    return view('login');
})->name('login');

Route::get('/register', function () {
    if (Auth::check()) {
        return redirect('/dashboard');
    }
    return view('register');
})->name('register');

// Authentication routes (using Sanctum API auth with session fallback)
Route::post('/login', function () {
    $credentials = request()->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    if (Auth::attempt($credentials, request()->boolean('remember'))) {
        request()->session()->regenerate();
        return redirect()->intended('/dashboard');
    }

    return back()->withErrors([
        'email' => 'The provided credentials do not match our records.',
    ]);
})->name('login');

Route::post('/register', function () {
    $validated = request()->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users',
        'password' => 'required|min:6|confirmed',
        'phone' => 'nullable|string',
        'role_id' => 'required|in:2,3', // 2 = Teacher, 3 = Student, Admin created via CLI
    ]);

    $user = \App\Models\User::create([
        'name' => $validated['name'],
        'email' => $validated['email'],
        'password' => bcrypt($validated['password']),
        'phone' => $validated['phone'] ?? null,
        'role_id' => $validated['role_id'],
    ]);

    Auth::login($user);
    return redirect('/dashboard');
})->name('register');

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');

// Protected Dashboard Routes
Route::middleware(['auth'])->group(function () {
    // Main dashboard redirect based on role
    Route::get('/dashboard', function () {
        $user = Auth::user();
        if ($user->isStudent()) {
            return redirect('/student-dashboard');
        } elseif ($user->isTeacher()) {
            return redirect('/teacher-dashboard');
        } elseif ($user->isAdmin()) {
            return redirect('/admin-dashboard');
        }
        abort(403);
    })->name('dashboard');

    // ========================== STUDENT ROUTES ==========================
    Route::middleware('student')->group(function () {
        // Student Dashboard
        Route::get('/student-dashboard', function () {
            $user = Auth::user();
            
            // Create student record if it doesn't exist
            $student = $user->student;
            if (!$student) {
                $student = \App\Models\Student::create([
                    'user_id' => $user->id,
                    'enrollment_number' => 'STU-' . str_pad($user->id, 5, '0', STR_PAD_LEFT),
                ]);
            }
            
            $courses = $student->enrollments()->with('course')->get();
            $grades = $student->grades()->with('course')->latest()->limit(5)->get();
            
            $gpa = 0;
            if ($grades->isNotEmpty()) {
                $total = $grades->sum(fn($g) => $g->score ? ($g->score / 100) * 4.0 : 0);
                $gpa = $grades->count() > 0 ? round($total / $grades->count(), 2) : 0;
            }
            
            return view('student-dashboard', [
                'user' => $user,
                'student' => $student,
                'courses' => $courses,
                'grades' => $grades,
                'gpa' => $gpa,
            ]);
        })->name('student.dashboard');

        Route::get('/student/courses', function () {
            $user = Auth::user();
            $student = $user->student ?? \App\Models\Student::firstOrCreate(
                ['user_id' => $user->id],
                ['enrollment_number' => 'STU-' . str_pad($user->id, 5, '0', STR_PAD_LEFT)]
            );
            $courses = $student->enrollments()->with('course')->get();
            return view('student-courses', ['courses' => $courses]);
        })->name('student.courses');

        Route::get('/student/grades', function () {
            $user = Auth::user();
            $student = $user->student ?? \App\Models\Student::firstOrCreate(
                ['user_id' => $user->id],
                ['enrollment_number' => 'STU-' . str_pad($user->id, 5, '0', STR_PAD_LEFT)]
            );
            $grades = $student->grades()->with('course')->get();
            
            $gpa = 0;
            if ($grades->isNotEmpty()) {
                $total = $grades->sum(fn($g) => $g->score ? ($g->score / 100) * 4.0 : 0);
                $gpa = $grades->count() > 0 ? round($total / $grades->count(), 2) : 0;
            }
            
            return view('student-grades', ['grades' => $grades, 'gpa' => $gpa]);
        })->name('student.grades');

        Route::get('/student/assignments', function () {
            $user = Auth::user();
            $student = $user->student ?? \App\Models\Student::firstOrCreate(
                ['user_id' => $user->id],
                ['enrollment_number' => 'STU-' . str_pad($user->id, 5, '0', STR_PAD_LEFT)]
            );
            $courseIds = $student->enrollments()->pluck('course_id');
            $assignments = \App\Models\Assignment::whereIn('course_id', $courseIds)->with('course')->orderBy('due_date')->get();
            return view('student-assignments', ['assignments' => $assignments]);
        })->name('student.assignments');
    });

    // ========================== TEACHER ROUTES ==========================
    Route::middleware('teacher')->group(function () {
        // Teacher Dashboard
        Route::get('/teacher-dashboard', function () {
            $user = Auth::user();
            
            // Create teacher record if it doesn't exist
            $teacher = $user->teacher;
            if (!$teacher) {
                $teacher = \App\Models\Teacher::create([
                    'user_id' => $user->id,
                ]);
            }
            
            $courses = $teacher->courses()->withCount('enrollments')->get();
            $recentGrades = \App\Models\Grade::whereIn('course_id', $teacher->courses()->pluck('id'))
                ->latest()->limit(10)->with('student', 'course')->get();
            
            return view('teacher-dashboard', [
                'user' => $user,
                'teacher' => $teacher,
                'courses' => $courses,
                'recentGrades' => $recentGrades,
            ]);
        })->name('teacher.dashboard');
        
        Route::get('/teacher/courses', function () {
            $teacher = Auth::user()->teacher ?? \App\Models\Teacher::firstOrCreate(
                ['user_id' => Auth::id()]
            );
            $courses = $teacher->courses()->with('enrollments')->get();
            return view('teacher-courses', ['courses' => $courses]);
        })->name('teacher.courses');

        Route::post('/teacher/courses', function (\Illuminate\Http\Request $request) {
            $request->validate([
                'course_code' => 'required|unique:courses,code',
                'title' => 'required|string|max:255',
                'description' => 'required|string|max:1000',
                'semester' => 'required|string|max:20',
                'credits' => 'required|integer|min:1|max:4',
            ]);

            $teacher = Auth::user()->teacher ?? \App\Models\Teacher::firstOrCreate(
                ['user_id' => Auth::id()]
            );
            \App\Models\Course::create([
                'teacher_id' => $teacher->id,
                'code' => $request->course_code,
                'name' => $request->title,
                'description' => $request->description,
                'semester' => $request->semester,
                'credits' => $request->credits,
            ]);

            return back()->with('success', 'Course created!');
        })->name('teacher.courses.store');

        Route::get('/teacher/students', function () {
            $teacher = Auth::user()->teacher ?? \App\Models\Teacher::firstOrCreate(
                ['user_id' => Auth::id()]
            );
            $courseIds = $teacher->courses()->pluck('id');
            $enrollments = \App\Models\Enrollment::whereIn('course_id', $courseIds)
                ->with('student.user', 'course')->get();
            return view('teacher-students', ['enrollments' => $enrollments]);
        })->name('teacher.students');

        Route::get('/teacher/grades', function () {
            $teacher = Auth::user()->teacher ?? \App\Models\Teacher::firstOrCreate(
                ['user_id' => Auth::id()]
            );
            $courseIds = $teacher->courses()->pluck('id');
            $enrollments = \App\Models\Enrollment::whereIn('course_id', $courseIds)
                ->with('student.user', 'course')->get();
            return view('teacher-grades', ['enrollments' => $enrollments, 'courses' => $teacher->courses]);
        })->name('teacher.grades');

        Route::post('/teacher/grades', function (\Illuminate\Http\Request $request) {
            $request->validate([
                'student_id' => 'required|exists:students,id',
                'course_id' => 'required|exists:courses,id',
                'score' => 'required|numeric|min:0|max:100',
            ]);

            $course = \App\Models\Course::find($request->course_id);
            $teacher = Auth::user()->teacher ?? \App\Models\Teacher::firstOrCreate(
                ['user_id' => Auth::id()]
            );

            if ($course->teacher_id !== $teacher->id) {
                abort(403);
            }

            $letterGrade = $request->score >= 90 ? 'A' : ($request->score >= 80 ? 'B' : ($request->score >= 70 ? 'C' : ($request->score >= 60 ? 'D' : 'F')));

            \App\Models\Grade::create([
                'student_id' => $request->student_id,
                'course_id' => $request->course_id,
                'score' => $request->score,
                'letter_grade' => $letterGrade,
                'type' => 'exam',
                'teacher_id' => $teacher->id,
            ]);

            return back()->with('success', 'Grade recorded!');
        })->name('teacher.grades.store');

        Route::get('/teacher/analytics', function () {
            $teacher = Auth::user()->teacher ?? \App\Models\Teacher::firstOrCreate(
                ['user_id' => Auth::id()]
            );
            $courses = $teacher->courses()->withCount('enrollments')->get();
            
            $courseStats = $courses->map(function ($course) {
                $grades = $course->grades;
                $averageScore = $grades->avg('score') ?? 0;
                return [
                    'course' => $course,
                    'studentCount' => $course->enrollments_count,
                    'averageScore' => round($averageScore, 2),
                    'grades' => $grades,
                ];
            });

            return view('teacher-analytics', ['courseStats' => $courseStats]);
        })->name('teacher.analytics');
    });

    // ========================== ADMIN ROUTES ==========================
    Route::middleware('admin')->group(function () {
        // Admin Dashboard
        Route::get('/admin-dashboard', function () {
            $stats = [
                'total_users' => \App\Models\User::count(),
                'total_students' => \App\Models\User::whereHas('role', fn($q) => $q->where('name', 'student'))->count(),
                'total_teachers' => \App\Models\User::whereHas('role', fn($q) => $q->where('name', 'teacher'))->count(),
                'total_courses' => \App\Models\Course::count(),
            ];
            return view('admin-dashboard', ['stats' => $stats]);
        })->name('admin.dashboard');

        Route::get('/admin/users', function () {
            $users = \App\Models\User::with('role')->paginate(15);
            return view('admin-users', ['users' => $users]);
        })->name('admin.users');

        Route::post('/admin/users', function (\Illuminate\Http\Request $request) {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users',
                'password' => 'required|min:6',
                'role_id' => 'required|in:1,2,3',
            ]);

            \App\Models\User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => bcrypt($request->password),
                'role_id' => $request->role_id,
            ]);

            return back()->with('success', 'User created!');
        })->name('admin.users.store');

        Route::delete('/admin/users/{user}', function (\App\Models\User $user) {
            if ($user->id === Auth::id()) {
                return back()->with('error', 'Cannot delete yourself');
            }

            try {
                // If user is a teacher, delete their courses and related data (cascade)
                if ($user->teacher) {
                    $teacher = $user->teacher;
                    $courses = \App\Models\Course::where('teacher_id', $teacher->id)->get();
                    
                    foreach ($courses as $course) {
                        // Get all assignments for this course
                        $assignments = $course->assignments()->pluck('id');
                        
                        // Delete grades for these assignments
                        \App\Models\Grade::whereIn('assignment_id', $assignments)->delete();
                        
                        // Delete grades for this course
                        \App\Models\Grade::where('course_id', $course->id)->delete();
                        
                        // Delete assignments
                        $course->assignments()->delete();
                        
                        // Delete enrollments
                        $course->enrollments()->delete();
                        
                        // Delete the course
                        $course->delete();
                    }
                    
                    // Delete grades created by this teacher
                    \App\Models\Grade::where('teacher_id', $teacher->id)->delete();
                    
                    // Delete teacher record
                    $teacher->delete();
                }

                // If user is a student, delete their enrollments and grades
                if ($user->student) {
                    $student = $user->student;
                    
                    // Delete grades for this student
                    \App\Models\Grade::where('student_id', $student->id)->delete();
                    
                    // Delete enrollments
                    $student->enrollments()->delete();
                    
                    // Delete student record
                    $student->delete();
                }

                // Finally delete the user
                $user->delete();
                return back()->with('success', 'User and associated data deleted successfully!');
            } catch (\Exception $e) {
                return back()->with('error', 'Error deleting user: ' . $e->getMessage());
            }
        })->name('admin.users.delete');

        Route::get('/admin/courses', function () {
            $courses = \App\Models\Course::with('teacher.user')->paginate(15);
            return view('admin-courses', ['courses' => $courses]);
        })->name('admin.courses');

        Route::post('/admin/courses', function (\Illuminate\Http\Request $request) {
            $request->validate([
                'code' => 'required|unique:courses',
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'credits' => 'required|integer|min:1|max:4',
                'semester' => 'required|string',
            ]);

            \App\Models\Course::create([
                'code' => $request->code,
                'name' => $request->name,
                'description' => $request->description ?? '',
                'credits' => $request->credits,
                'semester' => $request->semester,
                'teacher_id' => 1, // Default teacher, can be changed later
            ]);

            return back()->with('success', 'Course created!');
        })->name('admin.courses.store');

        Route::delete('/admin/courses/{course}', function (\App\Models\Course $course) {
            try {
                // Delete grades for assignments in this course
                $assignmentIds = $course->assignments()->pluck('id');
                \App\Models\Grade::whereIn('assignment_id', $assignmentIds)->delete();
                
                // Delete grades for this course
                \App\Models\Grade::where('course_id', $course->id)->delete();
                
                // Delete assignments
                $course->assignments()->delete();
                
                // Delete enrollments
                $course->enrollments()->delete();
                
                // Delete the course
                $course->delete();
                
                return back()->with('success', 'Course and associated data deleted!');
            } catch (\Exception $e) {
                return back()->with('error', 'Error deleting course: ' . $e->getMessage());
            }
        })->name('admin.courses.delete');

        Route::get('/admin/statistics', function () {
            $stats = [
                'total_users' => \App\Models\User::count(),
                'total_students' => \App\Models\User::whereHas('role', fn($q) => $q->where('name', 'student'))->count(),
                'total_teachers' => \App\Models\User::whereHas('role', fn($q) => $q->where('name', 'teacher'))->count(),
                'total_courses' => \App\Models\Course::count(),
                'total_enrollments' => \App\Models\Enrollment::count(),
                'total_grades' => \App\Models\Grade::count(),
            ];
            return view('admin-statistics', ['stats' => $stats]);
        })->name('admin.statistics');
    });
});

// CHATBOT ROUTE (with Student Context)
Route::post('/chat', function (\Illuminate\Http\Request $request) {
    // Require authentication
    if (!auth()->check()) {
        return response()->json([
            'success' => false,
            'reply' => 'Please log in to use the chat.',
        ], 401);
    }

    try {
        $message = $request->validate(['message' => 'required|string|max:5000'])['message'];
        
        $service = app(\App\Services\ChatService::class);
        $reply = $service->sendMessage($message);
        
        return response()->json([
            'success' => true,
            'reply' => $reply,
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'reply' => 'Error: ' . $e->getMessage(),
        ], 500);
    }
})->name('chat.send');


// Development utility routes (remove in production)
Route::get('/dev/fix-db', function () {
    try {
        $results = [];
        
        // Fix students table
        \DB::statement('ALTER TABLE students MODIFY student_id VARCHAR(255) NULL');
        $results[] = '✓ students.student_id made nullable';
        
        \DB::statement('ALTER TABLE students MODIFY enrollment_year VARCHAR(255) NULL');
        $results[] = '✓ students.enrollment_year made nullable';
        
        // Fix teachers table  
        \DB::statement('ALTER TABLE teachers MODIFY teacher_id VARCHAR(255) NULL');
        $results[] = '✓ teachers.teacher_id made nullable';
        
        \DB::statement('ALTER TABLE teachers MODIFY department VARCHAR(255) NULL');
        $results[] = '✓ teachers.department made nullable';
        
        return response()->json(['success' => true, 'results' => $results]);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
    }
});



