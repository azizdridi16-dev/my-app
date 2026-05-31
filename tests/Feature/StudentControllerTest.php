<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Student;
use App\Models\Grade;
use App\Models\Course;
use App\Models\Teacher;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StudentControllerTest extends TestCase
{
    use DatabaseTransactions;

    private User $studentUser;
    private Student $student;
    private User $teacherUser;
    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $studentRole = Role::firstOrCreate(['name' => 'student']);
        $teacherRole = Role::firstOrCreate(['name' => 'teacher']);

        $this->studentUser = User::factory()->create(['role_id' => $studentRole->id]);
        $this->student = Student::factory()->create(['user_id' => $this->studentUser->id]);

        $this->teacherUser = User::factory()->create(['role_id' => $teacherRole->id]);
        $this->teacher = Teacher::factory()->create(['user_id' => $this->teacherUser->id]);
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
        $otherStudentRole = Role::firstOrCreate(['name' => 'student']);
        $otherStudentUser = User::factory()->create(['role_id' => $otherStudentRole->id]);
        $otherStudent = Student::factory()->create(['user_id' => $otherStudentUser->id]);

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
