<?php

namespace Tests\Feature;

use App\Models\Commentaire;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentaireTest extends TestCase
{
    use RefreshDatabase;

    private function makeSignalement(User $owner): Signalement
{
    $categorie = \App\Models\Categorie::forceCreate(['nom' => 'Test', 'slug' => 'test']);

    return Signalement::forceCreate([
        'user_id'      => $owner->id,
        'categorie_id' => $categorie->id,
        'titre'        => 'Test',
        'description'  => 'Description',
        'adresse'      => 'Adresse test',
    ]);
}

    public function test_user_can_add_comment(): void
    {
        $owner = User::factory()->create();
        $signalement = $this->makeSignalement($owner);

        $this->actingAs($owner)
            ->post("/signalements/{$signalement->id}/commentaires", ['message' => 'Bonjour'])
            ->assertRedirect();

        $this->assertDatabaseHas('commentaires', ['message' => 'Bonjour']);
    }

    public function test_comment_notifies_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $signalement = $this->makeSignalement($owner);

        $this->actingAs($other)
            ->post("/signalements/{$signalement->id}/commentaires", ['message' => 'Salut']);

        $this->assertSame(1, $owner->unreadNotifications()->count());
    }

    public function test_only_author_can_delete_comment(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $signalement = $this->makeSignalement($owner);

        $commentaire = Commentaire::create([
            'signalement_id' => $signalement->id,
            'user_id'        => $owner->id,
            'message'        => 'Mon commentaire',
        ]);

        $this->actingAs($other)
            ->delete("/commentaires/{$commentaire->id}")
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete("/commentaires/{$commentaire->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('commentaires', ['id' => $commentaire->id]);
    }
}