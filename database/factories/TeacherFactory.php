<?php

namespace Database\Factories;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TeacherFactory extends Factory
{
    protected $model = Teacher::class;

    public function definition(): array
    {
        return [
            'user_id' => User::withoutEvents(fn () => User::factory()->state(['role_id' => 2])->create())->id,
            'teacher_id' => 'TCH' . fake()->unique()->numerify('######'),
            'department' => fake()->randomElement(['Computer Science', 'Mathematics', 'Physics', 'Biology']),
            'specialization' => fake()->randomElement(['Programming', 'Data Science', 'Web Development', 'AI/ML']),
        ];
    }
}
