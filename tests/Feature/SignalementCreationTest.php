<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SignalementCreationTest extends TestCase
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
            'titre'        => 'Nid de poule',
            'description'  => 'Un gros nid de poule devant l\'école.',
            'categorie_id' => Categorie::factory()->create()->id,
            'adresse'      => '12 rue des Écoles',
        ], $overrides);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/signalements/create')->assertRedirect('/login');
        $this->post('/signalements', $this->payload())->assertRedirect('/login');
    }

    public function test_create_form_is_displayed_with_active_categories_only(): void
    {
        Categorie::factory()->create(['nom' => 'Voirie']);
        Categorie::factory()->inactive()->create(['nom' => 'Archivée']);

        $this->actingAs($this->citoyen())
            ->get('/signalements/create')
            ->assertOk()
            ->assertSee('Voirie')
            ->assertDontSee('Archivée');
    }

    public function test_citoyen_can_create_signalement_with_status_en_attente(): void
    {
        $user = $this->citoyen();
        $data = $this->payload();

        $response = $this->actingAs($user)->post('/signalements', $data);

        $signalement = Signalement::first();

        $response->assertRedirect(route('signalements.show', $signalement));
        $this->assertDatabaseHas('signalements', [
            'id'           => $signalement->id,
            'user_id'      => $user->id,
            'titre'        => 'Nid de poule',
            'categorie_id' => $data['categorie_id'],
            'adresse'      => '12 rue des Écoles',
            'statut'       => 'en_attente',
        ]);
    }

    public function test_statut_and_owner_cannot_be_forced_from_the_form(): void
    {
        $user = $this->citoyen();
        $autre = $this->citoyen();

        $this->actingAs($user)->post('/signalements', $this->payload([
            'statut'  => 'resolu',
            'user_id' => $autre->id,
        ]));

        $signalement = Signalement::first();
        $this->assertSame('en_attente', $signalement->statut);
        $this->assertSame($user->id, $signalement->user_id);
    }

    public function test_creation_requires_the_main_fields(): void
    {
        $this->actingAs($this->citoyen())
            ->post('/signalements', [])
            ->assertSessionHasErrors(['titre', 'description', 'categorie_id', 'adresse']);

        $this->assertDatabaseCount('signalements', 0);
    }

    public function test_inactive_or_unknown_category_is_rejected(): void
    {
        $inactive = Categorie::factory()->inactive()->create();
        $user = $this->citoyen();

        $this->actingAs($user)
            ->post('/signalements', $this->payload(['categorie_id' => $inactive->id]))
            ->assertSessionHasErrors('categorie_id');

        $this->actingAs($user)
            ->post('/signalements', $this->payload(['categorie_id' => 9999]))
            ->assertSessionHasErrors('categorie_id');

        $this->assertDatabaseCount('signalements', 0);
    }

    public function test_creation_is_logged(): void
    {
        $user = $this->citoyen();

        $this->actingAs($user)->post('/signalements', $this->payload());

        $this->assertDatabaseHas('activity_log', [
            'description' => 'a créé le signalement Nid de poule',
            'causer_id'   => $user->id,
        ]);
    }

    public function test_index_shows_the_new_signalement_button(): void
    {
        $this->actingAs($this->citoyen())
            ->get('/signalements')
            ->assertOk()
            ->assertSee(route('signalements.create'));
    }
}
