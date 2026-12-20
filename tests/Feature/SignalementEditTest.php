<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SignalementEditTest extends TestCase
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

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'titre'        => 'Titre modifié',
            'description'  => 'Description modifiée',
            'categorie_id' => Categorie::factory()->create()->id,
            'adresse'      => 'Nouvelle adresse',
        ], $overrides);
    }

    public function test_owner_can_see_edit_form_when_en_attente(): void
    {
        $user = $this->citoyen();
        $signalement = Signalement::factory()->create(['user_id' => $user->id, 'titre' => 'Mon titre']);

        $this->actingAs($user)
            ->get("/signalements/{$signalement->id}/edit")
            ->assertOk()
            ->assertSee('Mon titre');
    }

    public function test_owner_can_update_en_attente_signalement(): void
    {
        $user = $this->citoyen();
        $signalement = Signalement::factory()->create(['user_id' => $user->id]);
        $data = $this->payload();

        $this->actingAs($user)
            ->put("/signalements/{$signalement->id}", $data)
            ->assertRedirect(route('signalements.show', $signalement));

        $this->assertDatabaseHas('signalements', [
            'id'           => $signalement->id,
            'titre'        => 'Titre modifié',
            'description'  => 'Description modifiée',
            'categorie_id' => $data['categorie_id'],
            'adresse'      => 'Nouvelle adresse',
            'statut'       => 'en_attente',
        ]);
    }

    public function test_update_cannot_change_status(): void
    {
        $user = $this->citoyen();
        $signalement = Signalement::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->put("/signalements/{$signalement->id}", $this->payload(['statut' => 'resolu']));

        $this->assertSame('en_attente', $signalement->fresh()->statut);
    }

    public function test_owner_cannot_edit_once_signalement_is_no_longer_en_attente(): void
    {
        $user = $this->citoyen();

        foreach (['en_cours', 'resolu', 'rejete'] as $statut) {
            $signalement = Signalement::factory()->statut($statut)->create(['user_id' => $user->id]);

            $this->actingAs($user)->get("/signalements/{$signalement->id}/edit")->assertForbidden();
            $this->actingAs($user)->put("/signalements/{$signalement->id}", $this->payload())->assertForbidden();

            $this->assertNotSame('Titre modifié', $signalement->fresh()->titre);
        }
    }

    public function test_other_citoyen_cannot_edit(): void
    {
        $signalement = Signalement::factory()->create();
        $intrus = $this->citoyen();

        $this->actingAs($intrus)->get("/signalements/{$signalement->id}/edit")->assertForbidden();
        $this->actingAs($intrus)->put("/signalements/{$signalement->id}", $this->payload())->assertForbidden();

        $this->assertNotSame('Titre modifié', $signalement->fresh()->titre);
    }

    public function test_admin_cannot_edit_a_citoyen_signalement(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $signalement = Signalement::factory()->create();

        $this->actingAs($admin)->get("/signalements/{$signalement->id}/edit")->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $signalement = Signalement::factory()->create();

        $this->get("/signalements/{$signalement->id}/edit")->assertRedirect('/login');
        $this->put("/signalements/{$signalement->id}", $this->payload())->assertRedirect('/login');
    }

    public function test_update_validates_input(): void
    {
        $user = $this->citoyen();
        $signalement = Signalement::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->put("/signalements/{$signalement->id}", ['titre' => ''])
            ->assertSessionHasErrors(['titre', 'description', 'categorie_id', 'adresse']);
    }

    public function test_owner_can_keep_a_category_that_was_deactivated_since(): void
    {
        $user = $this->citoyen();
        $categorie = Categorie::factory()->inactive()->create();
        $signalement = Signalement::factory()->create(['user_id' => $user->id, 'categorie_id' => $categorie->id]);

        $this->actingAs($user)
            ->put("/signalements/{$signalement->id}", $this->payload(['categorie_id' => $categorie->id]))
            ->assertSessionHasNoErrors();
    }

    public function test_edit_buttons_depend_on_policy(): void
    {
        $user = $this->citoyen();
        $modifiable = Signalement::factory()->create(['user_id' => $user->id]);
        $verrouille = Signalement::factory()->statut('en_cours')->create(['user_id' => $user->id]);

        $this->actingAs($user)->get("/signalements/{$modifiable->id}")
            ->assertSee(route('signalements.edit', $modifiable));

        $this->actingAs($user)->get("/signalements/{$verrouille->id}")
            ->assertDontSee(route('signalements.edit', $verrouille));
    }
}
