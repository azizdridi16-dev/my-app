<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    public function definition(): array
    {
        return [
            'title' => 'Assignment: ' . fake()->word(),
            'description' => fake()->sentence(),
            'course_id' => Course::factory(),
            'max_score' => 100,
            'due_date' => fake()->dateTimeBetween('now', '+1 year'),
        ];
    }
}
