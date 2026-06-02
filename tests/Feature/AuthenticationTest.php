<?php

namespace Tests\Feature;

use App\Models\Student;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    public function test_user_login_with_valid_credentials(): void
    {
        $student = Student::factory()->create();
        $user = $student->user;

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        // Login redirects to /dashboard first
        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_access_protected_routes_without_auth(): void
    {
        $response = $this->get('/student-dashboard');
        $response->assertRedirect('/login');
    }
}
