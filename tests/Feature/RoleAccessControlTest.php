<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RoleAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['admin', 'lecturer', 'student'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }
    }

    private function createUserWithRole(string $role): User
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_student_cannot_access_staff_or_admin_routes(): void
    {
        
        $student = $this->createUserWithRole('student');

        $this->actingAs($student)->get('/dashboard')->assertOk();
        $this->actingAs($student)->get('/classroom')->assertOk();

        $this->actingAs($student)->get('/analytics')->assertForbidden();
        $this->actingAs($student)->get('/live-monitor')->assertForbidden();
        $this->actingAs($student)->get('/courses')->assertForbidden();
        $this->actingAs($student)->get('/admin/users')->assertForbidden();
    }

    public function test_lecturer_can_access_teaching_tools_but_not_admin_users(): void
    {
        $lecturer = $this->createUserWithRole('lecturer');

        $this->actingAs($lecturer)->get('/dashboard')->assertOk();
        $this->actingAs($lecturer)->get('/analytics')->assertOk();
        $this->actingAs($lecturer)->get('/live-monitor')->assertOk();
        $this->actingAs($lecturer)->get('/courses')->assertOk();

        $this->actingAs($lecturer)->get('/admin/users')->assertForbidden();
    }

    public function test_admin_can_access_admin_and_analytics_routes(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/analytics')->assertOk();
        $this->actingAs($admin)->get('/live-monitor')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
    }
}