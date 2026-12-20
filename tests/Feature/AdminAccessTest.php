<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'citoyen', 'guard_name' => 'web']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/logs')->assertRedirect('/login');
    }

    public function test_citoyen_cannot_access_admin_logs(): void
    {
        $user = User::factory()->create();
        $user->assignRole('citoyen');

        $this->actingAs($user)->get('/admin/logs')->assertForbidden();
    }

    public function test_user_without_role_cannot_access_admin_logs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/logs')->assertForbidden();
    }

    public function test_admin_can_access_admin_logs(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)->get('/admin/logs')->assertOk();
    }
public function test_admin_can_see_dashboard(): void
{
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Tableau de bord Admin');
}

public function test_citoyen_cannot_see_dashboard(): void
{
    $user = User::factory()->create();
    $user->assignRole('citoyen');

    $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
}}