<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition(): array
    {
        return [
            'code' => 'CRS' . fake()->unique()->numerify('###'),
            'name' => fake()->word() . ' ' . fake()->word(),
            'description' => fake()->sentence(),
            'credits' => fake()->randomElement([3, 4, 5]),
            'semester' => fake()->randomElement(['Fall 2024', 'Spring 2025', 'Summer 2025']),
            'teacher_id' => Teacher::factory(),
            'max_students' => 30,
        ];
    }
}
