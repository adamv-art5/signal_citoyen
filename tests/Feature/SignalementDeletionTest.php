<?php

namespace Tests\Feature;

use App\Models\PieceJointe;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SignalementDeletionTest extends TestCase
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

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    public function test_owner_can_delete_en_attente_signalement(): void
    {
        $user = $this->citoyen();
        $signalement = Signalement::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->delete("/signalements/{$signalement->id}")
            ->assertRedirect(route('signalements.index'));

        $this->assertDatabaseMissing('signalements', ['id' => $signalement->id]);
    }

    public function test_owner_cannot_delete_once_signalement_is_no_longer_en_attente(): void
    {
        $user = $this->citoyen();

        foreach (['en_cours', 'resolu', 'rejete'] as $statut) {
            $signalement = Signalement::factory()->statut($statut)->create(['user_id' => $user->id]);

            $this->actingAs($user)->delete("/signalements/{$signalement->id}")->assertForbidden();

            $this->assertDatabaseHas('signalements', ['id' => $signalement->id]);
        }
    }

    public function test_other_citoyen_cannot_delete(): void
    {
        $signalement = Signalement::factory()->create();

        $this->actingAs($this->citoyen())
            ->delete("/signalements/{$signalement->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('signalements', ['id' => $signalement->id]);
    }

    public function test_admin_can_delete_any_signalement_whatever_its_status(): void
    {
        $admin = $this->admin();

        foreach (['en_attente', 'en_cours', 'resolu', 'rejete'] as $statut) {
            $signalement = Signalement::factory()->statut($statut)->create();

            $this->actingAs($admin)
                ->delete("/signalements/{$signalement->id}")
                ->assertRedirect(route('admin.signalements'));

            $this->assertDatabaseMissing('signalements', ['id' => $signalement->id]);
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $signalement = Signalement::factory()->create();

        $this->delete("/signalements/{$signalement->id}")->assertRedirect('/login');

        $this->assertDatabaseHas('signalements', ['id' => $signalement->id]);
    }

    public function test_deleting_removes_files_and_attachments(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('signalements/principale.jpg', 'x');
        Storage::disk('public')->put('signalements/pieces/p1.jpg', 'x');

        $user = $this->citoyen();
        $signalement = Signalement::factory()->create([
            'user_id'    => $user->id,
            'photo_path' => 'signalements/principale.jpg',
        ]);
        $piece = PieceJointe::create([
            'signalement_id' => $signalement->id,
            'type'           => 'image',
            'fichier_path'   => 'signalements/pieces/p1.jpg',
        ]);

        $this->actingAs($user)->delete("/signalements/{$signalement->id}");

        Storage::disk('public')->assertMissing('signalements/principale.jpg');
        Storage::disk('public')->assertMissing('signalements/pieces/p1.jpg');
        $this->assertDatabaseMissing('pieces_jointes', ['id' => $piece->id]);
    }

    public function test_deletion_is_logged(): void
    {
        $user = $this->citoyen();
        $signalement = Signalement::factory()->create(['user_id' => $user->id, 'titre' => 'À supprimer']);

        $this->actingAs($user)->delete("/signalements/{$signalement->id}");

        $this->assertDatabaseHas('activity_log', [
            'description' => 'a supprimé le signalement À supprimer',
            'causer_id'   => $user->id,
        ]);
    }

    public function test_admin_detail_page_has_a_delete_button(): void
    {
        $signalement = Signalement::factory()->create();

        $this->actingAs($this->admin())
            ->get("/admin/signalements/{$signalement->id}")
            ->assertOk()
            ->assertSee(route('signalements.destroy', $signalement));
    }
}
