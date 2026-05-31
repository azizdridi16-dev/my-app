<?php

namespace Tests\Unit;

use App\Models\Student;
use App\Models\Grade;
use App\Models\Course;
use App\Models\Teacher;
use App\Models\User;
use App\Models\Role;
use PHPUnit\Framework\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase as BaseTestCase;

class StudentTest extends BaseTestCase
{
    use DatabaseTransactions;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        $studentRole = Role::firstOrCreate(['name' => 'student']);
        $teacherRole = Role::firstOrCreate(['name' => 'teacher']);

        // Create student user
        $studentUser = User::factory()->create(['role_id' => $studentRole->id]);
        $this->student = Student::factory()->create(['user_id' => $studentUser->id]);

        // Create teacher
        $teacherUser = User::factory()->create(['role_id' => $teacherRole->id]);
        $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);

        // Create courses
        Course::factory(3)->create(['teacher_id' => $teacher->id]);
    }

    public function test_student_gpa_calculation(): void
    {
        $course1 = Course::first();
        $course2 = Course::skip(1)->first();
        $course3 = Course::skip(2)->first();

        Grade::create([
            'student_id' => $this->student->id,
            'course_id' => $course1->id,
            'score' => 95,
            'grade_letter' => 'A',
        ]);

        Grade::create([
            'student_id' => $this->student->id,
            'course_id' => $course2->id,
            'score' => 85,
            'grade_letter' => 'B',
        ]);

        Grade::create([
            'student_id' => $this->student->id,
            'course_id' => $course3->id,
            'score' => 75,
            'grade_letter' => 'C',
        ]);

        $gpa = $this->student->calculateGPA();

        $this->assertIsFloat($gpa);
        $this->assertEquals(85.0, $gpa);
    }

    public function test_grade_letter_assignment(): void
    {
        $course = Course::first();

        $grade = Grade::create([
            'student_id' => $this->student->id,
            'course_id' => $course->id,
            'score' => 92,
            'grade_letter' => 'A',
        ]);

        $this->assertEquals('A', $grade->letter_grade);

        $grade2 = Grade::create([
            'student_id' => $this->student->id,
            'course_id' => Course::skip(1)->first()->id,
            'score' => 55,
            'grade_letter' => 'F',
        ]);

        $this->assertEquals('F', $grade2->letter_grade);
    }

    public function test_enrolled_courses_list(): void
    {
        $course1 = Course::first();
        $course2 = Course::skip(1)->first();

        // Enroll student
        $this->student->enrollments()->create([
            'course_id' => $course1->id,
            'status' => 'active',
        ]);

        $this->student->enrollments()->create([
            'course_id' => $course2->id,
            'status' => 'active',
        ]);

        $enrolledCourses = $this->student->getEnrolledCourses();

        $this->assertCount(2, $enrolledCourses);
        $this->assertEquals($course1->id, $enrolledCourses[0]->course->id);
        $this->assertEquals($course2->id, $enrolledCourses[1]->course->id);
    }
}
