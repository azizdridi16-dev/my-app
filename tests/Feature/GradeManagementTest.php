<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Course;
use App\Models\Grade;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GradeManagementTest extends TestCase
{
    use DatabaseTransactions;

    private User $teacherUser;
    private Teacher $teacher;
    private User $studentUser;
    private Student $student;
    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $teacherRole = Role::firstOrCreate(['name' => 'teacher']);
        $studentRole = Role::firstOrCreate(['name' => 'student']);

        $this->teacherUser = User::factory()->create(['role_id' => $teacherRole->id]);
        $this->teacher = Teacher::factory()->create(['user_id' => $this->teacherUser->id]);

        $this->studentUser = User::factory()->create(['role_id' => $studentRole->id]);
        $this->student = Student::factory()->create(['user_id' => $this->studentUser->id]);

        $this->course = Course::factory()->create(['teacher_id' => $this->teacher->id]);
    }

    public function test_teacher_can_enter_grades(): void
    {
        $response = $this->actingAs($this->teacherUser)
            ->postJson('/api/grades', [
                'student_id' => $this->student->id,
                'course_id' => $this->course->id,
                'score' => 95,
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('data.score', 95);
        $response->assertJsonPath('data.letter_grade', 'A');
    }

    public function test_teacher_cannot_modify_grades_for_other_courses(): void
    {
        // Create another teacher and course
        $otherTeacherRole = Role::firstOrCreate(['name' => 'teacher']);
        $otherTeacherUser = User::factory()->create(['role_id' => $otherTeacherRole->id]);
        $otherTeacher = Teacher::factory()->create(['user_id' => $otherTeacherUser->id]);
        $otherCourse = Course::factory()->create(['teacher_id' => $otherTeacher->id]);

        $response = $this->actingAs($this->teacherUser)
            ->postJson('/api/grades', [
                'student_id' => $this->student->id,
                'course_id' => $otherCourse->id,
                'score' => 95,
            ]);

        $response->assertStatus(403);
    }

    public function test_student_cannot_modify_own_grades(): void
    {
        // Create a grade as teacher first
        Grade::create([
            'student_id' => $this->student->id,
            'course_id' => $this->course->id,
            'score' => 85,
            'grade_letter' => 'B',
        ]);

        // Try to update as student
        $grade = Grade::first();
        $response = $this->actingAs($this->studentUser)
            ->putJson("/api/grades/{$grade->id}", [
                'score' => 100,
            ]);

        $response->assertStatus(403);
    }

    public function test_grade_calculation_is_accurate(): void
    {
        $scores = [95, 85, 75];

        foreach ($scores as $score) {
            Grade::create([
                'student_id' => $this->student->id,
                'course_id' => Course::factory()->create(['teacher_id' => $this->teacher->id])->id,
                'score' => $score,
                'grade_letter' => $this->calculateLetterGrade($score),
            ]);
        }

        $this->student->refresh();
        $this->student->updateGPA();

        $expectedGPA = array_sum($scores) / count($scores);
        $this->assertEquals(round($expectedGPA, 2), $this->student->gpa);
    }

    private function calculateLetterGrade(float $score): string
    {
        if ($score >= 90) return 'A';
        if ($score >= 80) return 'B';
        if ($score >= 70) return 'C';
        if ($score >= 60) return 'D';
        return 'F';
    }
}
