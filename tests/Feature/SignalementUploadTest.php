<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\PieceJointe;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SignalementUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'titre'        => 'Lampadaire cassé',
            'description'  => 'Le lampadaire ne fonctionne plus.',
            'categorie_id' => Categorie::factory()->create()->id,
            'adresse'      => 'Avenue Hassan II',
        ], $overrides);
    }

    public function test_main_photo_is_stored_on_public_disk_and_path_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/signalements', $this->payload([
            'photo' => UploadedFile::fake()->image('photo.png'),
        ]))->assertSessionHasNoErrors();

        $signalement = Signalement::first();

        $this->assertNotNull($signalement->photo_path);
        Storage::disk('public')->assertExists($signalement->photo_path);
    }

    public function test_photo_is_optional(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/signalements', $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertNull(Signalement::first()->photo_path);
    }

    public function test_png_is_accepted(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/signalements', $this->payload(['photo' => UploadedFile::fake()->image('photo.png')]))
            ->assertSessionHasNoErrors();
    }

    public function test_multiple_attachments_create_pieces_jointes(): void
    {
        $this->actingAs(User::factory()->create())->post('/signalements', $this->payload([
            'pieces_jointes' => [
                UploadedFile::fake()->image('a.png'),
                UploadedFile::fake()->image('b.png'),
            ],
        ]))->assertSessionHasNoErrors();

        $signalement = Signalement::first();

        $this->assertCount(2, $signalement->piecesJointes);

        foreach ($signalement->piecesJointes as $piece) {
            $this->assertSame('image', $piece->type);
            Storage::disk('public')->assertExists($piece->fichier_path);
        }
    }

    public function test_non_image_file_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/signalements', $this->payload([
                'photo' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('photo');

        $this->assertDatabaseCount('signalements', 0);
    }

    public function test_image_formats_other_than_jpg_png_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/signalements', $this->payload(['photo' => UploadedFile::fake()->image('anim.gif')]))
            ->assertSessionHasErrors('photo');
    }

    public function test_image_over_2_mb_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/signalements', $this->payload([
                'photo' => UploadedFile::fake()->image('grosse.png')->size(2049),
            ]))
            ->assertSessionHasErrors('photo');

        $this->actingAs(User::factory()->create())
            ->post('/signalements', $this->payload([
                'pieces_jointes' => [UploadedFile::fake()->image('grosse.png')->size(3000)],
            ]))
            ->assertSessionHasErrors('pieces_jointes.0');

        $this->assertDatabaseCount('signalements', 0);
    }

    public function test_image_of_exactly_2_mb_is_accepted(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/signalements', $this->payload([
                'photo' => UploadedFile::fake()->image('limite.png')->size(2048),
            ]))
            ->assertSessionHasNoErrors();
    }

    public function test_too_many_attachments_are_rejected(): void
    {
        $fichiers = collect(range(1, 6))->map(fn ($i) => UploadedFile::fake()->image("p{$i}.png"))->all();

        $this->actingAs(User::factory()->create())
            ->post('/signalements', $this->payload(['pieces_jointes' => $fichiers]))
            ->assertSessionHasErrors('pieces_jointes');
    }

    public function test_update_replaces_photo_and_deletes_the_old_file(): void
    {
        $user = User::factory()->create();
        Storage::disk('public')->put('signalements/ancienne.jpg', 'x');
        $signalement = Signalement::factory()->create([
            'user_id'    => $user->id,
            'photo_path' => 'signalements/ancienne.jpg',
        ]);

        $this->actingAs($user)->put("/signalements/{$signalement->id}", $this->payload([
            'photo' => UploadedFile::fake()->image('nouvelle.png'),
        ]))->assertSessionHasNoErrors();

        $signalement->refresh();

        $this->assertNotSame('signalements/ancienne.jpg', $signalement->photo_path);
        Storage::disk('public')->assertMissing('signalements/ancienne.jpg');
        Storage::disk('public')->assertExists($signalement->photo_path);
    }

    public function test_update_without_new_photo_keeps_the_current_one(): void
    {
        $user = User::factory()->create();
        Storage::disk('public')->put('signalements/gardee.jpg', 'x');
        $signalement = Signalement::factory()->create([
            'user_id'    => $user->id,
            'photo_path' => 'signalements/gardee.jpg',
        ]);

        $this->actingAs($user)->put("/signalements/{$signalement->id}", $this->payload());

        $this->assertSame('signalements/gardee.jpg', $signalement->fresh()->photo_path);
        Storage::disk('public')->assertExists('signalements/gardee.jpg');
    }

    public function test_update_can_remove_the_photo(): void
    {
        $user = User::factory()->create();
        Storage::disk('public')->put('signalements/a-retirer.jpg', 'x');
        $signalement = Signalement::factory()->create([
            'user_id'    => $user->id,
            'photo_path' => 'signalements/a-retirer.jpg',
        ]);

        $this->actingAs($user)->put("/signalements/{$signalement->id}", $this->payload([
            'supprimer_photo' => '1',
        ]));

        $this->assertNull($signalement->fresh()->photo_path);
        Storage::disk('public')->assertMissing('signalements/a-retirer.jpg');
    }

    public function test_update_can_remove_own_attachments_but_not_those_of_another_signalement(): void
    {
        $user = User::factory()->create();
        $signalement = Signalement::factory()->create(['user_id' => $user->id]);
        $autre = Signalement::factory()->create();

        Storage::disk('public')->put('signalements/pieces/mienne.jpg', 'x');
        Storage::disk('public')->put('signalements/pieces/autre.jpg', 'x');

        $mienne = PieceJointe::create([
            'signalement_id' => $signalement->id, 'type' => 'image', 'fichier_path' => 'signalements/pieces/mienne.jpg',
        ]);
        $etrangere = PieceJointe::create([
            'signalement_id' => $autre->id, 'type' => 'image', 'fichier_path' => 'signalements/pieces/autre.jpg',
        ]);

        $this->actingAs($user)->put("/signalements/{$signalement->id}", $this->payload([
            'supprimer_pieces' => [$mienne->id, $etrangere->id],
        ]));

        $this->assertDatabaseMissing('pieces_jointes', ['id' => $mienne->id]);
        Storage::disk('public')->assertMissing('signalements/pieces/mienne.jpg');

        $this->assertDatabaseHas('pieces_jointes', ['id' => $etrangere->id]);
        Storage::disk('public')->assertExists('signalements/pieces/autre.jpg');
    }

    public function test_show_page_displays_the_photo_and_attachments(): void
    {
        $user = User::factory()->create();
        Storage::disk('public')->put('signalements/principale.jpg', 'x');
        Storage::disk('public')->put('signalements/pieces/p.jpg', 'x');

        $signalement = Signalement::factory()->create([
            'user_id'    => $user->id,
            'photo_path' => 'signalements/principale.jpg',
        ]);
        PieceJointe::create([
            'signalement_id' => $signalement->id, 'type' => 'image', 'fichier_path' => 'signalements/pieces/p.jpg',
        ]);

        $this->actingAs($user)
            ->get("/signalements/{$signalement->id}")
            ->assertOk()
            ->assertSee('signalements/principale.jpg')
            ->assertSee('signalements/pieces/p.jpg');
    }
}
