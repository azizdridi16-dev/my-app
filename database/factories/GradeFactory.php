<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

class GradeFactory extends Factory
{
    protected $model = Grade::class;

    public function definition(): array
    {
        $score = fake()->randomFloat(2, 0, 100);
        return [
            'student_id' => Student::factory(),
            'course_id' => Course::factory(),
            'assignment_id' => Assignment::factory(),
            'score' => $score,
            'grade_letter' => $this->getGradeLetter($score),
            'type' => fake()->randomElement(['assignment', 'exam', 'midterm', 'final', 'participation']),
            'feedback' => fake()->sentence(),
            'teacher_id' => Teacher::factory(),
        ];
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
