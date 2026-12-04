<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_directory_requires_authentication()
    {
        $this->getJson('/api/users')->assertUnauthorized();
    }

    public function test_student_cannot_list_all_users()
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/users')
            ->assertForbidden();
    }

    public function test_administrator_can_list_users()
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/users')
            ->assertOk()
            ->assertJsonStructure(['users']);
    }

    public function test_student_cannot_change_user_roles()
    {
        $student = User::factory()->create(['role' => 'student']);
        $target = User::factory()->create(['role' => 'student']);

        $this->actingAs($student, 'sanctum')
            ->putJson('/api/users/'.$target->id.'/role', ['role' => 'admin'])
            ->assertForbidden();

        $this->assertSame('student', $target->fresh()->role);
    }
}
