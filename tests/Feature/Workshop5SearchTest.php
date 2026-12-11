<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Workshop5SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_course_page_loads(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get('/courses')
            ->assertOk()
            ->assertViewIs('course.list')
            ->assertSee('course-search');
    }

    public function test_course_search_returns_matching_authorized_courses(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->createCourse($user, ['name' => 'Laravel Basics']);
        $this->createCourse($user, ['name' => 'JavaScript Basics']);

        $this->actingAs($user)
            ->getJson('/courses/search?search=laravel')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Laravel Basics'])
            ->assertJsonMissing(['name' => 'JavaScript Basics']);
    }

    public function test_course_search_returns_empty_for_no_match(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->createCourse($user, ['name' => 'Laravel Basics']);

        $this->actingAs($user)
            ->getJson('/courses/search?search=python')
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_empty_course_search_returns_all_authorized_courses(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $this->createCourse($user, ['name' => 'Owned Course']);
        $this->createCourse($other, ['name' => 'Other Course']);

        $this->actingAs($user)
            ->getJson('/courses/search')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Owned Course'])
            ->assertJsonMissing(['name' => 'Other Course']);
    }

    public function test_admin_can_search_all_courses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $other = User::factory()->create(['role' => 'user']);
        $this->createCourse($other, ['name' => 'Admin Visible Laravel']);

        $this->actingAs($admin)
            ->getJson('/courses/search?search=laravel')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Admin Visible Laravel']);
    }

    public function test_course_search_response_contains_frontend_fields(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->createCourse($user);

        $this->actingAs($user)
            ->getJson('/courses/search')
            ->assertOk()
            ->assertJsonStructure([
                '*' => ['id', 'name', 'description', 'duration', 'fee', 'difficulty', 'is_active'],
            ]);
    }

    public function test_course_page_and_search_require_authentication(): void
    {
        $this->get('/courses')->assertRedirect('/login');
        $this->getJson('/courses/search')->assertUnauthorized();
    }

    public function test_student_page_returns_view_without_server_rendered_students(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Student::create([
            'name' => 'Fetch Only Student',
            'email' => 'fetch@example.com',
            'phone' => '123456',
        ]);

        $this->actingAs($user)
            ->get('/students')
            ->assertOk()
            ->assertViewIs('student.list')
            ->assertDontSee('Fetch Only Student');
    }

    public function test_student_data_returns_first_and_second_pages(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        for ($i = 1; $i <= 15; $i++) {
            Student::create([
                'name' => 'Student '.$i,
                'email' => 'student'.$i.'@example.com',
                'phone' => '100'.$i,
            ]);
        }

        $first = $this->actingAs($user)
            ->getJson('/students/data?page=1')
            ->assertOk()
            ->assertJsonCount(10, 'students')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 2)
            ->json('students');

        $second = $this->actingAs($user)
            ->getJson('/students/data?page=2')
            ->assertOk()
            ->assertJsonCount(5, 'students')
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2)
            ->json('students');

        $this->assertNotSame($first[0]['id'], $second[0]['id']);
    }

    public function test_student_search_pagination_counts_only_matches(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        for ($i = 1; $i <= 12; $i++) {
            Student::create([
                'name' => $i <= 11 ? 'John Student '.$i : 'Jane Student',
                'email' => 'person'.$i.'@example.com',
                'phone' => '200'.$i,
            ]);
        }

        $this->actingAs($user)
            ->getJson('/students/data?search=john&page=1')
            ->assertOk()
            ->assertJsonCount(10, 'students')
            ->assertJsonPath('last_page', 2);

        $this->actingAs($user)
            ->getJson('/students/data?search=john&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'students');
    }

    public function test_empty_search_returns_all_students_and_no_match_is_empty(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Student::create([
            'name' => 'Only Student',
            'email' => 'only@example.com',
            'phone' => '555',
        ]);

        $this->actingAs($user)
            ->getJson('/students/data?search=')
            ->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('last_page', 1);

        $this->actingAs($user)
            ->getJson('/students/data?search=missing')
            ->assertOk()
            ->assertExactJson([
                'students' => [],
                'current_page' => 1,
                'last_page' => 1,
            ]);
    }

    public function test_invalid_student_page_is_normalized_safely(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Student::create([
            'name' => 'One Student',
            'email' => 'one@example.com',
            'phone' => '111',
        ]);

        $this->actingAs($user)
            ->getJson('/students/data?page=999')
            ->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('current_page', 1);

        $this->actingAs($user)
            ->getJson('/students/data?page=not-a-page')
            ->assertOk()
            ->assertJsonPath('current_page', 1);
    }

    public function test_student_data_requires_authentication(): void
    {
        $this->get('/students')->assertRedirect('/login');
        $this->getJson('/students/data')->assertUnauthorized();
    }

    private function createCourse(User $user, array $attributes = []): Course
    {
        return $user->courses()->create(array_merge([
            'name' => 'Test Course',
            'description' => 'Test description',
            'duration' => 8,
            'fee' => 299.00,
            'difficulty' => 'Easy',
            'is_active' => true,
        ], $attributes));
    }
}
