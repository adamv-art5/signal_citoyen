<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CategorieTest extends TestCase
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
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    private function citoyen(): User
    {
        $user = User::factory()->create();
        $user->assignRole('citoyen');

        return $user;
    }


    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/categories')->assertRedirect('/login');
    }

    public function test_citoyen_cannot_see_categories(): void
    {
        $this->actingAs($this->citoyen())
            ->get('/admin/categories')
            ->assertForbidden();
    }

    public function test_citoyen_cannot_create_category(): void
    {
        $this->actingAs($this->citoyen())
            ->post('/admin/categories', ['nom' => 'Hack'])
            ->assertForbidden();

        $this->assertDatabaseMissing('categories', ['nom' => 'Hack']);
    }


    public function test_admin_can_see_categories_list(): void
    {
        Categorie::create(['nom' => 'Voirie', 'slug' => 'voirie']);

        $this->actingAs($this->admin())
            ->get('/admin/categories')
            ->assertOk()
            ->assertSee('Voirie');
    }


    public function test_admin_can_create_category_with_slug(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/categories', [
                'nom'         => 'Éclairage',
                'description' => 'Lampadaires',
                'actif'       => '1',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'nom'  => 'Éclairage',
            'slug' => 'eclairage',
        ]);
    }

    public function test_category_name_is_required(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/categories', ['nom' => ''])
            ->assertSessionHasErrors('nom');
    }

    public function test_category_name_must_be_unique(): void
    {
        Categorie::create(['nom' => 'Eau', 'slug' => 'eau']);

        $this->actingAs($this->admin())
            ->post('/admin/categories', ['nom' => 'Eau'])
            ->assertSessionHasErrors('nom');
    }


    public function test_admin_can_update_category(): void
    {
        $categorie = Categorie::create(['nom' => 'Eau', 'slug' => 'eau', 'actif' => true]);

        $this->actingAs($this->admin())
            ->put("/admin/categories/{$categorie->id}", [
                'nom'   => 'Eau potable',
                'actif' => '0',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $categorie->refresh();

        $this->assertSame('Eau potable', $categorie->nom);
        $this->assertSame('eau-potable', $categorie->slug);
        $this->assertFalse($categorie->actif);
    }

    public function test_category_can_keep_its_own_name_when_updating(): void
    {
        $categorie = Categorie::create(['nom' => 'Eau', 'slug' => 'eau']);

        $this->actingAs($this->admin())
            ->put("/admin/categories/{$categorie->id}", [
                'nom'         => 'Eau',
                'description' => 'Nouvelle description',
            ])
            ->assertSessionHasNoErrors();
    }


    public function test_admin_can_delete_empty_category(): void
    {
        $categorie = Categorie::create(['nom' => 'Temp', 'slug' => 'temp']);

        $this->actingAs($this->admin())
            ->delete("/admin/categories/{$categorie->id}")
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $categorie->id]);
    }

    public function test_cannot_delete_category_with_signalements(): void
    {
        $owner = $this->citoyen();
        $categorie = Categorie::create(['nom' => 'Voirie', 'slug' => 'voirie']);

        Signalement::forceCreate([
            'user_id'      => $owner->id,
            'categorie_id' => $categorie->id,
            'titre'        => 'Trou',
            'description'  => 'Grand trou',
            'adresse'      => 'Rue 1',
        ]);

        $this->actingAs($this->admin())
            ->delete("/admin/categories/{$categorie->id}")
            ->assertSessionHasErrors('categorie');

        $this->assertDatabaseHas('categories', ['id' => $categorie->id]);
    }


    public function test_actions_are_logged(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/categories', ['nom' => 'Transport']);

        $this->assertDatabaseHas('activity_log', [
            'description' => 'a créé la catégorie Transport',
            'causer_id'   => $admin->id,
        ]);
    }
}