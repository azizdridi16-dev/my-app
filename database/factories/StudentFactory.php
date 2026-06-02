<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'user_id' => User::withoutEvents(fn () => User::factory()->state(['role_id' => 3])->create())->id,
            'student_id' => 'STU' . fake()->unique()->numerify('######'),
            'enrollment_year' => fake()->year(),
            'section' => fake()->randomElement(['A', 'B', 'C']),
            'gpa' => fake()->randomFloat(2, 0, 4),
        ];
    }
}
