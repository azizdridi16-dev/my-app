<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Role;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AcademicDataSeeder extends Seeder
{
    public function run(): void
    {
        // Get roles
        $adminRole = Role::where('name', 'admin')->first();
        $teacherRole = Role::where('name', 'teacher')->first();
        $studentRole = Role::where('name', 'student')->first();

        // Create admin user
        $adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@academic.com',
            'password' => Hash::make('password'),
            'role_id' => $adminRole->id,
            'phone' => '1234567890',
            'bio' => 'System Administrator',
        ]);

        // Create teachers and their courses
        $teachers = [];
        for ($i = 1; $i <= 3; $i++) {
            $teacherUser = User::create([
                'name' => "Teacher {$i}",
                'email' => "teacher{$i}@academic.com",
                'password' => Hash::make('password'),
                'role_id' => $teacherRole->id,
                'phone' => '123456789' . $i,
                'bio' => "Experienced teacher in Computer Science",
            ]);

            $teacher = Teacher::firstOrCreate(
                ['user_id' => $teacherUser->id],
                [
                    'teacher_id' => 'TCH' . str_pad($i, 6, '0', STR_PAD_LEFT),
                    'department' => 'Computer Science',
                    'specialization' => ['Programming', 'Data Science', 'Web Development'][$i - 1],
                ]
            );

            $teachers[] = $teacher;
        }

        // Create courses for each teacher
        $courses = [];
        $courseNames = [
            'Introduction to Programming',
            'Web Development',
            'Data Structures and Algorithms',
            'Database Design',
            'Web Technologies',
            'Software Engineering',
        ];

        foreach ($teachers as $idx => $teacher) {
            for ($j = 0; $j < 2; $j++) {
                $course = Course::create([
                    'code' => 'CRS' . str_pad(count($courses) + 1, 3, '0', STR_PAD_LEFT),
                    'name' => $courseNames[count($courses) % count($courseNames)],
                    'description' => 'A comprehensive course covering fundamental concepts',
                    'credits' => 3,
                    'semester' => ['Fall 2024', 'Spring 2025'][rand(0, 1)],
                    'teacher_id' => $teacher->id,
                    'max_students' => 30,
                ]);
                $courses[] = $course;

                // Create assignments for each course
                for ($k = 1; $k <= 2; $k++) {
                    Assignment::create([
                        'title' => "Assignment {$k} - {$course->name}",
                        'description' => "Complete assignment {$k} with specified requirements",
                        'course_id' => $course->id,
                        'max_score' => 100,
                        'due_date' => now()->addDays(7 * $k),
                    ]);
                }
            }
        }

        // Create students and enroll them in courses
        for ($i = 1; $i <= 10; $i++) {
            $studentUser = User::create([
                'name' => "Student {$i}",
                'email' => "student{$i}@academic.com",
                'password' => Hash::make('password'),
                'role_id' => $studentRole->id,
                'phone' => '987654321' . $i,
                'bio' => "Enrolled student",
            ]);

            $student = Student::firstOrCreate(
                ['user_id' => $studentUser->id],
                [
                    'student_id' => 'STU' . str_pad($i, 6, '0', STR_PAD_LEFT),
                    'enrollment_year' => '2024',
                    'section' => ['A', 'B', 'C'][$i % 3],
                    'gpa' => 0,
                ]
            );

            // Enroll student in 3-4 random courses
            $randomCourses = Course::inRandomOrder()->limit(rand(3, 4))->get();
            foreach ($randomCourses as $course) {
                Enrollment::create([
                    'student_id' => $student->id,
                    'course_id' => $course->id,
                    'status' => 'active',
                    'enrolled_at' => now(),
                ]);

                // Create grades for this enrollment
                $assignments = $course->assignments()->get();
                foreach ($assignments as $assignment) {
                    $score = rand(60, 100);
                    Grade::create([
                        'student_id' => $student->id,
                        'course_id' => $course->id,
                        'assignment_id' => $assignment->id,
                        'score' => $score,
                        'grade_letter' => $this->getGradeLetter($score),
                        'type' => 'assignment',
                        'feedback' => 'Good work! Please review feedback comments.',
                        'teacher_id' => $course->teacher_id,
                    ]);
                }

                // Add exam and final grades
                foreach (['exam', 'final'] as $type) {
                    $score = rand(60, 100);
                    Grade::create([
                        'student_id' => $student->id,
                        'course_id' => $course->id,
                        'assignment_id' => null,
                        'score' => $score,
                        'grade_letter' => $this->getGradeLetter($score),
                        'type' => $type,
                        'feedback' => 'Excellent performance!',
                        'teacher_id' => $course->teacher_id,
                    ]);
                }
            }

            $student->updateGPA();
        }
    }

    private function getGradeLetter($score): string
    {
        if ($score >= 90) return 'A';
        if ($score >= 80) return 'B';
        if ($score >= 70) return 'C';
        if ($score >= 60) return 'D';
        return 'F';
    }
}
