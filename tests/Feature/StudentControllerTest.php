<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Student;
use App\Models\Grade;
use App\Models\Course;
use App\Models\Teacher;
use App\Models\Enrollment;
use Tests\TestCase;

class StudentControllerTest extends TestCase
{
    private User $studentUser;
    private Student $student;
    private User $teacherUser;
    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        // Use factory to create student and teacher (auto-generate user_ids)
        $this->student = Student::factory()->create();
        $this->studentUser = $this->student->user;

        $this->teacher = Teacher::factory()->create();
        $this->teacherUser = $this->teacher->user;
    }

    public function test_student_can_view_own_dashboard(): void
    {
        $response = $this->actingAs($this->studentUser)
            ->getJson('/api/student/dashboard');

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
    }

    public function test_student_cannot_view_other_student_data(): void
    {
        // Create another student
        $otherStudent = Student::factory()->create();
        $otherStudentUser = $otherStudent->user;

        // Create a grade for the other student
        $course = Course::factory()->create(['teacher_id' => $this->teacher->id]);
        Grade::create([
            'student_id' => $otherStudent->id,
            'course_id' => $course->id,
            'score' => 95,
            'grade_letter' => 'A',
        ]);

        // Try to access other student's grades
        $response = $this->actingAs($this->studentUser)
            ->getJson('/api/student/grades');

        // Should only return own grades (none in this case)
        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertCount(0, $response->json('data'));
    }

    public function test_student_can_view_enrolled_courses(): void
    {
        $course = Course::factory()->create(['teacher_id' => $this->teacher->id]);
        Enrollment::create([
            'student_id' => $this->student->id,
            'course_id' => $course->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->studentUser)
            ->getJson('/api/student/courses');

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_student_can_view_grades(): void
    {
        $course = Course::factory()->create(['teacher_id' => $this->teacher->id]);
        Grade::create([
            'student_id' => $this->student->id,
            'course_id' => $course->id,
            'score' => 85,
            'grade_letter' => 'B',
        ]);

        $response = $this->actingAs($this->studentUser)
            ->getJson('/api/student/grades');

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals($course->name, $response->json('data')[0]['course']);
    }
}
