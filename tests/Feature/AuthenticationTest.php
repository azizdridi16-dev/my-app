<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_login_with_valid_credentials(): void
    {
        $studentRole = Role::firstOrCreate(['name' => 'student']);
        $user = User::factory()->create([
            'role_id' => $studentRole->id,
            'email' => 'test@example.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $this->assertAuthenticated();
    }

    public function test_user_cannot_access_protected_routes_without_auth(): void
    {
        $response = $this->getJson('/api/student/dashboard');
        $response->assertUnauthorized();
    }
}
