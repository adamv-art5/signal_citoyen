<?php

namespace Tests\Feature;

use App\Models\Commentaire;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilCitoyenTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_see_the_feed(): void
    {
        $this->get('/publications')->assertRedirect('/login');
    }

    public function test_citizen_sees_other_citizens_signalements(): void
    {
        $signalement = Signalement::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get('/publications')
            ->assertOk()
            ->assertSee($signalement->titre);
    }

    public function test_comment_appears_on_detail_page(): void
    {
        $signalement = Signalement::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post("/signalements/{$signalement->id}/commentaires", ['message' => 'Meme probleme ici'])
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->get("/signalements/{$signalement->id}")
            ->assertOk()
            ->assertSee('Meme probleme ici')
            ->assertSee(route('commentaires.destroy', Commentaire::first()));
    }
}
