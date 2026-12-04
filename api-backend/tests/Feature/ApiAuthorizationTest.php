<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Session;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_administrator_can_be_bootstrapped_from_verified_cli_account()
    {
        $user = User::factory()->create([
            'role' => 'student',
            'email_verified_at' => now(),
        ]);

        $this->artisan('attendance:make-admin', ['email' => $user->email])
            ->expectsConfirmation("Promote {$user->email} to administrator?", 'yes')
            ->assertExitCode(0);

        $this->assertSame('admin', $user->fresh()->role);
    }

    public function test_admin_bootstrap_refuses_unverified_accounts()
    {
        $user = User::factory()->create([
            'role' => 'student',
            'email_verified_at' => null,
        ]);

        $this->artisan('attendance:make-admin', ['email' => $user->email])
            ->expectsOutput('The account email is not verified. Refusing administrator promotion.')
            ->assertExitCode(1);

        $this->assertSame('student', $user->fresh()->role);
    }

    public function test_logout_revokes_the_current_personal_access_token()
    {
        $user = User::factory()->create(['role' => 'student']);
        $plainTextToken = $user->createToken('test-token')->plainTextToken;

        $this->withToken($plainTextToken)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'test-token',
        ]);
    }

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

    public function test_user_can_read_own_profile_but_not_another_users_profile()
    {
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/users/'.$student->id)
            ->assertOk();

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/users/'.$otherStudent->id)
            ->assertForbidden();
    }

    public function test_course_creation_uses_the_authenticated_instructor()
    {
        $instructor = User::factory()->create(['role' => 'instructor']);
        $otherInstructor = User::factory()->create(['role' => 'instructor']);

        $this->actingAs($instructor, 'sanctum')
            ->postJson('/api/courses', [
                'course_no' => 'CSE105',
                'course_title' => 'Computer Networks',
                'instructor_id' => $otherInstructor->id,
                'status' => false,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('courses', [
            'course_no' => 'CSE105',
            'instructor_id' => $instructor->id,
            'status' => 'active',
        ]);
    }

    public function test_instructor_cannot_create_a_session_for_another_instructors_course()
    {
        $owner = User::factory()->create(['role' => 'instructor']);
        $otherInstructor = User::factory()->create(['role' => 'instructor']);
        $course = Course::create([
            'course_no' => 'CSE106',
            'course_title' => 'Software Engineering',
            'status' => 'active',
            'instructor_id' => $owner->id,
            'unique_code' => 'CODE_OWNER2',
        ]);

        $this->actingAs($otherInstructor, 'sanctum')
            ->postJson('/api/sessions', [
                'date' => now()->toDateString(),
                'start_time' => '11:00:00',
                'end_time' => '12:00:00',
                'course_id' => $course->id,
            ])
            ->assertForbidden();
    }

    public function test_new_sessions_are_always_created_active()
    {
        $instructor = User::factory()->create(['role' => 'instructor']);
        $course = Course::create([
            'course_no' => 'CSE104',
            'course_title' => 'Operating Systems',
            'status' => 'active',
            'instructor_id' => $instructor->id,
            'unique_code' => 'CODE_SESSION1',
        ]);

        $this->actingAs($instructor, 'sanctum')
            ->postJson('/api/sessions', [
                'date' => now()->toDateString(),
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'status' => 'ended',
                'course_id' => $course->id,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('sessions', [
            'course_id' => $course->id,
            'status' => 'active',
        ]);
    }

    public function test_instructor_cannot_modify_another_instructors_course()
    {
        $owner = User::factory()->create(['role' => 'instructor']);
        $otherInstructor = User::factory()->create(['role' => 'instructor']);
        $course = Course::create([
            'course_no' => 'CSE101',
            'course_title' => 'Introduction to Computing',
            'status' => 'active',
            'instructor_id' => $owner->id,
            'unique_code' => 'CODE_OWNER1',
        ]);

        $this->actingAs($otherInstructor, 'sanctum')
            ->putJson('/api/courses/'.$course->id, ['course_title' => 'Unauthorized edit'])
            ->assertForbidden();

        $this->assertSame('Introduction to Computing', $course->fresh()->course_title);
    }

    public function test_course_enrollment_uses_authenticated_student_identity()
    {
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $instructor = User::factory()->create(['role' => 'instructor']);
        $course = Course::create([
            'course_no' => 'CSE102',
            'course_title' => 'Data Structures',
            'status' => 'active',
            'instructor_id' => $instructor->id,
            'unique_code' => 'CODE_JOIN01',
        ]);

        $this->actingAs($student, 'sanctum')
            ->postJson('/api/courses/join', [
                'unique_code' => 'CODE_JOIN01',
                'student_id' => $otherStudent->id,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('enrollments', [
            'course_id' => $course->id,
            'student_id' => $student->id,
        ]);

        $this->actingAs($student, 'sanctum')
            ->postJson('/api/courses/join', ['unique_code' => 'CODE_JOIN01'])
            ->assertStatus(409);

        $this->assertDatabaseMissing('enrollments', [
            'course_id' => $course->id,
            'student_id' => $otherStudent->id,
        ]);
    }

    public function test_attendance_is_marked_for_authenticated_student_not_submitted_student_id()
    {
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $instructor = User::factory()->create(['role' => 'instructor']);
        $course = Course::create([
            'course_no' => 'CSE103',
            'course_title' => 'Database Systems',
            'status' => 'active',
            'instructor_id' => $instructor->id,
            'unique_code' => 'CODE_ATTEND1',
        ]);
        $enrollment = Enrollment::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
        ]);
        $session = Session::create([
            'date' => now()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'status' => 'active',
            'course_id' => $course->id,
        ]);

        $this->actingAs($student, 'sanctum')
            ->postJson('/api/sessions/'.$session->id.'/attendance', [
                'student_id' => $otherStudent->id,
                'students_id' => 'STUDENT-001',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('attendances', [
            'session_id' => $session->id,
            'enrollment_id' => $enrollment->id,
            'students_id' => 'STUDENT-001',
            'present' => 1,
        ]);

        $this->actingAs($student, 'sanctum')
            ->postJson('/api/sessions/'.$session->id.'/attendance', [
                'students_id' => 'STUDENT-001',
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('attendances', 1);
    }
}
