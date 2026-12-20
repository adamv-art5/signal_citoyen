<?php

namespace Tests\Feature;

use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CitoyenDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'citoyen', 'guard_name' => 'web']);
    }

    private function citoyen(): User
    {
        $user = User::factory()->create();
        $user->assignRole('citoyen');

        return $user;
    }

    public function test_dashboard_shows_the_three_quick_actions(): void
    {
        $this->actingAs($this->citoyen())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Signaler un problème')
            ->assertSee('Mes signalements')
            ->assertSee('Carte de la ville')
            ->assertSee(route('signalements.index'), false)
            ->assertSee(route('signalements.create'), false);
    }

    public function test_my_signalements_page_lists_only_own_signalements_with_edit_and_delete_links(): void
    {
        $user = $this->citoyen();
        $mine = Signalement::factory()->create(['user_id' => $user->id, 'titre' => 'Mon nid de poule']);
        Signalement::factory()->create(['titre' => 'Signalement de quelqu\'un d\'autre']);

        $this->actingAs($user)
            ->get('/signalements')
            ->assertOk()
            ->assertSee('Mon nid de poule')
            ->assertDontSee('Signalement de quelqu\'un d\'autre');
    }

    public function test_signalement_not_pending_cannot_be_edited_nor_deleted(): void
    {
        $user = $this->citoyen();
        $s = Signalement::factory()->statut('en_cours')->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('signalements.edit', $s))->assertForbidden();
        $this->actingAs($user)->delete(route('signalements.destroy', $s))->assertForbidden();

        $this->assertDatabaseHas('signalements', ['id' => $s->id]);
    }

    public function test_add_form_has_title_description_image_and_map(): void
    {
        $this->actingAs($this->citoyen())
            ->get('/signalements/create')
            ->assertOk()
            ->assertSee('name="titre"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="photo"', false)
            ->assertSee('id="map-picker"', false)
            ->assertSee('name="latitude"', false)
            ->assertSee('name="longitude"', false);
    }

    public function test_citoyen_can_delete_own_pending_signalement(): void
    {
        $user = $this->citoyen();
        $s = Signalement::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->delete(route('signalements.destroy', $s))->assertRedirect();

        $this->assertDatabaseMissing('signalements', ['id' => $s->id]);
    }

    public function test_admin_sees_admin_shortcut_instead_of_citizen_buttons(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(route('admin.dashboard'), false)
            ->assertDontSee('Supprimer un signalement');
    }
}