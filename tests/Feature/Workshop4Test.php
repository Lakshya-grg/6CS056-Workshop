<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Workshop4Test extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_default_user_role_and_hashed_password(): void
    {
        $response = $this->post('/register', [
            'name' => 'Alice Tester',
            'email' => 'alice@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'admin', // Attempt privilege escalation — must be ignored
        ]);

        $response->assertRedirect('/courses');
        $this->assertAuthenticated();

        $user = User::where('email', 'alice@example.com')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertNotSame('Password123!', $user->password);
        $this->assertTrue(Hash::check('Password123!', $user->password));
    }

    public function test_registration_validation_rejects_invalid_inputs(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        // Missing fields
        $this->post('/register', [])->assertSessionHasErrors(['name', 'email', 'password']);

        // Invalid email
        $this->post('/register', [
            'name' => 'Bob',
            'email' => 'not-an-email',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors(['email']);

        // Duplicate email
        $this->post('/register', [
            'name' => 'Bob',
            'email' => 'taken@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors(['email']);

        // Mismatched password confirmation
        $this->post('/register', [
            'name' => 'Bob',
            'email' => 'bob@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Different123!',
        ])->assertSessionHasErrors(['password']);

        $this->assertGuest();
    }

    public function test_user_can_login_and_session_is_regenerated(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'Secret123!',
        ]);

        $this->get('/login');
        $oldSessionId = session()->getId();

        $response = $this->post('/login', [
            'email' => 'login@example.com',
            'password' => 'Secret123!',
        ]);

        $response->assertRedirect('/courses');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_invalid_login_is_rejected_with_generic_message(): void
    {
        User::factory()->create([
            'email' => 'exists@example.com',
            'password' => 'Secret123!',
        ]);

        $wrongPassword = $this->post('/login', [
            'email' => 'exists@example.com',
            'password' => 'WrongPass!',
        ]);
        $wrongPassword->assertSessionHasErrors(['email' => 'The provided credentials are incorrect.']);
        $this->assertGuest();

        $unknownEmail = $this->post('/login', [
            'email' => 'missing@example.com',
            'password' => 'WrongPass!',
        ]);
        $unknownEmail->assertSessionHasErrors(['email' => 'The provided credentials are incorrect.']);
        $this->assertGuest();
    }

    public function test_protected_routes_require_authentication(): void
    {
        $this->get('/courses')->assertRedirect('/login');
        $this->get('/courses/create')->assertRedirect('/login');
        $this->get('/students')->assertRedirect('/login');
        $this->get('/students/create')->assertRedirect('/login');
    }

    public function test_logout_invalidates_session_and_blocks_protected_pages(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/courses')->assertOk();
        $oldSessionId = session()->getId();

        $response = $this->post('/logout');
        $response->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNotSame($oldSessionId, session()->getId());

        $this->get('/courses')->assertRedirect('/login');
        $this->get('/students')->assertRedirect('/login');
    }

    public function test_course_creation_assigns_authenticated_user_and_ignores_spoofed_user_id(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $response = $this->actingAs($owner)->post('/courses', [
            'name' => 'Laravel Security',
            'description' => 'Auth and Gates',
            'duration' => 12,
            'fee' => 15000,
            'difficulty' => 'Intermediate',
            'is_active' => 1,
            'user_id' => $other->id, // Must be ignored
        ]);

        $response->assertRedirect('/courses');
        $course = Course::where('name', 'Laravel Security')->firstOrFail();
        $this->assertSame($owner->id, $course->user_id);
    }

    public function test_owner_isolation_and_gate_authorization(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        $courseA = $userA->courses()->create([
            'name' => 'Course A Private',
            'description' => 'Owned by A',
            'duration' => 8,
            'fee' => 10000,
            'difficulty' => 'Beginner',
            'is_active' => true,
        ]);

        // User B cannot see Course A in list
        $this->actingAs($userB)->get('/courses')
            ->assertOk()
            ->assertDontSee('Course A Private');

        // User B cannot view, edit, update, or delete Course A
        $this->actingAs($userB)->get("/courses/{$courseA->id}")->assertForbidden();
        $this->actingAs($userB)->get("/courses/{$courseA->id}/edit")->assertForbidden();
        $this->actingAs($userB)->put("/courses/{$courseA->id}", [
            'name' => 'Hacked',
            'duration' => 1,
            'fee' => 1,
            'difficulty' => 'Easy',
        ])->assertForbidden();
        $this->actingAs($userB)->delete("/courses/{$courseA->id}")->assertForbidden();

        // User A can manage own course
        $this->actingAs($userA)->get('/courses')->assertOk()->assertSee('Course A Private');
        $this->actingAs($userA)->get("/courses/{$courseA->id}")->assertOk()->assertSee('Course A Private');
        $this->actingAs($userA)->get("/courses/{$courseA->id}/edit")->assertOk();
    }

    public function test_admin_seeder_and_admin_full_access_to_courses(): void
    {
        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('Admin@123', $admin->password));

        $regularUser = User::factory()->create();
        $course = $regularUser->courses()->create([
            'name' => 'User Owned Course',
            'description' => 'Visible to admin',
            'duration' => 10,
            'fee' => 12000,
            'difficulty' => 'Intermediate',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get('/courses')->assertOk()->assertSee('User Owned Course');
        $this->actingAs($admin)->get("/courses/{$course->id}")->assertOk()->assertSee('User Owned Course');
        $this->actingAs($admin)->get("/courses/{$course->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/courses/{$course->id}", [
            'name' => 'Admin Updated Course',
            'description' => 'Updated by admin',
            'duration' => 12,
            'fee' => 14000,
            'difficulty' => 'Advanced',
            'is_active' => 1,
        ])->assertRedirect('/courses');
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Admin Updated Course']);

        $this->actingAs($admin)->delete("/courses/{$course->id}")->assertRedirect('/courses');
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_students_are_shared_by_all_authenticated_users(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $this->actingAs($userA)->post('/students', [
            'name' => 'Shared Student',
            'email' => 'shared@student.edu',
            'phone' => '9800000001',
        ])->assertRedirect('/students');

        $student = Student::where('email', 'shared@student.edu')->firstOrFail();

        $this->actingAs($userB)->get('/students')->assertOk()->assertSee('Shared Student');
        $this->actingAs($userB)->get("/students/{$student->id}")->assertOk()->assertSee('Shared Student');
        $this->actingAs($userB)->get("/students/{$student->id}/edit")->assertOk();
    }

    public function test_navbar_renders_guest_and_auth_links(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Register')
            ->assertSee('Login')
            ->assertDontSee('Logout');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/courses')
            ->assertOk()
            ->assertSee('Courses')
            ->assertSee('Students')
            ->assertSee('Logout');
    }
}
