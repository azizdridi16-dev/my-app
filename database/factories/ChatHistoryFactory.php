<?php

namespace Database\Factories;

use App\Models\ChatHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChatHistoryFactory extends Factory
{
    protected $model = ChatHistory::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'message' => fake()->sentence(),
            'response' => fake()->paragraph(),
            'context_data' => [
                'user_type' => 'student',
                'timestamp' => now(),
            ],
            'status' => fake()->randomElement(['success', 'error']),
            'error_message' => null,
        ];
    }
}
