<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Workshop5Test extends TestCase
{
    use RefreshDatabase;

    public function test_course_search_respects_owner_isolation_and_admin_access(): void
    {
        $alice = User::factory()->create(['role' => 'user']);
        $bob = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $alice->courses()->create([
            'name' => 'Laravel Fundamentals',
            'duration' => 10,
            'fee' => 12000,
            'difficulty' => 'Beginner',
            'is_active' => true,
        ]);
        $alice->courses()->create([
            'name' => 'Python Data Science',
            'duration' => 12,
            'fee' => 15000,
            'difficulty' => 'Intermediate',
            'is_active' => true,
        ]);
        $bob->courses()->create([
            'name' => 'Laravel Advanced APIs',
            'duration' => 8,
            'fee' => 14000,
            'difficulty' => 'Advanced',
            'is_active' => true,
        ]);

        // Alice only sees her own Laravel course
        $this->actingAs($alice)->getJson('/courses/search?search=Laravel')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Laravel Fundamentals'])
            ->assertJsonMissing(['name' => 'Laravel Advanced APIs']);

        // Searching non-existing course returns empty array
        $this->actingAs($alice)->getJson('/courses/search?search=NonExistentXYZ')
            ->assertOk()
            ->assertJsonCount(0);

        // Clearing search returns all of Alice's courses
        $this->actingAs($alice)->getJson('/courses/search?search=')
            ->assertOk()
            ->assertJsonCount(2);

        // Admin sees all matching courses across users
        $this->actingAs($admin)->getJson('/courses/search?search=Laravel')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Laravel Fundamentals'])
            ->assertJsonFragment(['name' => 'Laravel Advanced APIs']);
    }

    public function test_course_search_and_student_data_require_authentication(): void
    {
        $this->getJson('/courses/search?search=Laravel')->assertUnauthorized();
        $this->getJson('/students/data?page=1')->assertUnauthorized();
    }

    public function test_student_index_returns_view_without_querying_students(): void
    {
        $user = User::factory()->create();
        Student::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '9800000001',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($user)->get('/students');
        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $response->assertOk()
            ->assertDontSee('John Doe')
            ->assertSee('id="student-table-body"', false)
            ->assertSee('id="student-search"', false)
            ->assertSee('id="student-pagination"', false);

        $this->assertFalse(
            $queries->contains(fn (string $q) => str_contains(strtolower($q), 'from "students"')),
            'StudentController@index must not query the students table.'
        );
    }

    public function test_student_data_endpoint_paginates_and_searches(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 25; $i++) {
            Student::create([
                'name' => sprintf('Student %02d', $i),
                'email' => "student{$i}@example.com",
                'phone' => sprintf('98000000%02d', $i),
            ]);
        }
        Student::create([
            'name' => 'John Special',
            'email' => 'john.special@example.com',
            'phone' => '9811111111',
        ]);

        // Page 1 (26 total => 3 pages of 10)
        $this->actingAs($user)->getJson('/students/data?page=1')
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(10, 'students');

        // Page 2
        $this->actingAs($user)->getJson('/students/data?page=2')
            ->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(10, 'students');

        // Page 3 (remaining 6)
        $this->actingAs($user)->getJson('/students/data?page=3')
            ->assertOk()
            ->assertJsonPath('current_page', 3)
            ->assertJsonPath('last_page', 3)
            ->assertJsonCount(6, 'students');

        // Search returns matching student starting from page 1
        $this->actingAs($user)->getJson('/students/data?search=John&page=1')
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonCount(1, 'students')
            ->assertJsonFragment(['name' => 'John Special']);

        // Search non-existent student
        $this->actingAs($user)->getJson('/students/data?search=NoSuchPerson&page=1')
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonCount(0, 'students');
    }

    public function test_course_page_contains_search_ui_and_csrf_meta(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/courses')
            ->assertOk()
            ->assertSee('name="csrf-token"', false)
            ->assertSee('id="course-search"', false)
            ->assertSee('id="course-results"', false);
    }
}
