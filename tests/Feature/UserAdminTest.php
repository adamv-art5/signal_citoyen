<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'citoyen', 'guard_name' => 'web']);
    }

    private function admin(): User
    {
        $user = User::factory()->create(['name' => 'Admin Racine']);
        $user->assignRole('admin');

        return $user;
    }

    private function citoyen(array $attrs = []): User
    {
        $user = User::factory()->create($attrs);
        $user->assignRole('citoyen');

        return $user;
    }


    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_citoyen_cannot_see_users(): void
    {
        $this->actingAs($this->citoyen())
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_citoyen_cannot_create_user(): void
    {
        $this->actingAs($this->citoyen())
            ->post('/admin/users', [
                'name'     => 'Pirate',
                'email'    => 'pirate@test.com',
                'password' => 'Password123',
                'role'     => 'admin',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'pirate@test.com']);
    }


    public function test_admin_can_see_users_list(): void
    {
        $this->citoyen(['name' => 'Alice Dupont']);

        $this->actingAs($this->admin())
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Alice Dupont');
    }

    public function test_admin_can_search_users(): void
    {
        $this->citoyen(['name' => 'Alice Dupont']);
        $this->citoyen(['name' => 'Bob Martin']);

        $this->actingAs($this->admin())
            ->get('/admin/users?q=Alice')
            ->assertOk()
            ->assertSee('Alice Dupont')
            ->assertDontSee('Bob Martin');
    }

    public function test_admin_can_see_user_detail(): void
    {
        $user = $this->citoyen(['email' => 'detail@test.com']);

        $this->actingAs($this->admin())
            ->get("/admin/users/{$user->id}")
            ->assertOk()
            ->assertSee('detail@test.com');
    }


    public function test_admin_can_create_user_with_role(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/users', [
                'name'      => 'Nouveau',
                'email'     => 'nouveau@test.com',
                'telephone' => '0600000000',
                'password'  => 'Password123',
                'role'      => 'citoyen',
            ])
            ->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'nouveau@test.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('citoyen'));
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Password123', $user->password));
    }

    public function test_create_user_validation(): void
    {
        $this->citoyen(['email' => 'pris@test.com']);

        $this->actingAs($this->admin())
            ->post('/admin/users', [
                'name'     => 'X',
                'email'    => 'pris@test.com',
                'password' => 'court',
                'role'     => 'superman',
            ])
            ->assertSessionHasErrors(['email', 'password', 'role']);
    }


    public function test_admin_can_update_user_and_role(): void
    {
        $user = $this->citoyen(['name' => 'Ancien Nom']);

        $this->actingAs($this->admin())
            ->put("/admin/users/{$user->id}", [
                'name'  => 'Nouveau Nom',
                'email' => $user->email,
                'role'  => 'admin',
            ])
            ->assertRedirect(route('admin.users.index'));

        $user = $user->fresh();

        $this->assertSame('Nouveau Nom', $user->name);
        $this->assertTrue($user->hasRole('admin'));
        $this->assertFalse($user->hasRole('citoyen'));
    }

    public function test_empty_password_does_not_change_password(): void
    {
        $user = $this->citoyen();
        $ancien = $user->password;

        $this->actingAs($this->admin())
            ->put("/admin/users/{$user->id}", [
                'name'     => $user->name,
                'email'    => $user->email,
                'role'     => 'citoyen',
                'password' => '',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($ancien, $user->fresh()->password);
    }

    public function test_admin_cannot_remove_own_admin_role(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put("/admin/users/{$admin->id}", [
                'name'  => $admin->name,
                'email' => $admin->email,
                'role'  => 'citoyen',
            ])
            ->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }


    public function test_admin_can_ban_user(): void
    {
        $user = $this->citoyen();

        $this->actingAs($this->admin())
            ->patch("/admin/users/{$user->id}/ban", [
                'ban_reason'   => 'Spam',
                'banned_until' => now()->addDay()->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHas('status');

        $user = $user->fresh();

        $this->assertTrue($user->is_banned);
        $this->assertSame('Spam', $user->ban_reason);
        $this->assertNotNull($user->banned_until);
    }

    public function test_admin_cannot_ban_himself(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch("/admin/users/{$admin->id}/ban")
            ->assertSessionHasErrors('user');

        $this->assertFalse($admin->fresh()->is_banned);
    }

    public function test_admin_can_unban_user(): void
    {
        $user = $this->citoyen();
        $user->forceFill(['is_banned' => true, 'ban_reason' => 'Test'])->save();

        $this->actingAs($this->admin())
            ->patch("/admin/users/{$user->id}/unban")
            ->assertSessionHas('status');

        $user = $user->fresh();

        $this->assertFalse($user->is_banned);
        $this->assertNull($user->ban_reason);
    }

    public function test_banned_user_is_logged_out_and_redirected(): void
    {
        $user = $this->citoyen();
        $user->forceFill(['is_banned' => true, 'ban_reason' => 'Spam'])->save();

        $this->actingAs($user)
            ->get('/profile')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_expired_ban_is_lifted_automatically(): void
    {
        $user = $this->citoyen();
        $user->forceFill([
            'is_banned'    => true,
            'banned_until' => now()->subDay(),
        ])->save();

        $this->actingAs($user)->get('/profile')->assertOk();

        $this->assertFalse($user->fresh()->is_banned);
    }


    public function test_admin_can_delete_user_without_signalements(): void
    {
        $user = $this->citoyen();

        $this->actingAs($this->admin())
            ->delete("/admin/users/{$user->id}")
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_delete_himself(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete("/admin/users/{$admin->id}")
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_cannot_delete_user_with_signalements(): void
    {
        $user = $this->citoyen();
        $categorie = Categorie::create(['nom' => 'Voirie', 'slug' => 'voirie']);

        Signalement::forceCreate([
            'user_id'      => $user->id,
            'categorie_id' => $categorie->id,
            'titre'        => 'Trou',
            'description'  => 'Grand trou',
            'adresse'      => 'Rue 1',
        ]);

        $this->actingAs($this->admin())
            ->delete("/admin/users/{$user->id}")
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }


    public function test_user_creation_is_logged(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/users', [
            'name'     => 'Nouveau',
            'email'    => 'log@test.com',
            'password' => 'Password123',
            'role'     => 'citoyen',
        ]);

        $this->assertDatabaseHas('activity_log', [
            'description' => "a créé l'utilisateur Nouveau (citoyen)",
            'causer_id'   => $admin->id,
        ]);
    }
}