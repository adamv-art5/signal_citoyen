<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SignalementLocalisationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'titre'        => 'Fuite d\'eau',
            'description'  => 'Une fuite importante.',
            'categorie_id' => Categorie::factory()->create()->id,
            'adresse'      => 'Boulevard Zerktouni',
        ], $overrides);
    }

    public function test_migration_adds_latitude_and_longitude_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('signalements', ['latitude', 'longitude']));
    }

    public function test_coordinates_are_optional(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/signalements', $this->payload())
            ->assertSessionHasNoErrors();

        $signalement = Signalement::first();
        $this->assertNull($signalement->latitude);
        $this->assertNull($signalement->longitude);
        $this->assertFalse($signalement->aUneLocalisation());
    }

    public function test_coordinates_are_saved_on_creation(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/signalements', $this->payload(['latitude' => '33.5731104', 'longitude' => '-7.5898434']))
            ->assertSessionHasNoErrors();

        $signalement = Signalement::first();

        $this->assertSame(33.5731104, $signalement->latitude);
        $this->assertSame(-7.5898434, $signalement->longitude);
        $this->assertTrue($signalement->aUneLocalisation());
    }

    public function test_coordinates_can_be_changed_and_cleared_on_update(): void
    {
        $user = User::factory()->create();
        $signalement = Signalement::factory()->create([
            'user_id' => $user->id, 'latitude' => 33.5, 'longitude' => -7.5,
        ]);

        $this->actingAs($user)->put("/signalements/{$signalement->id}", $this->payload([
            'latitude' => '31.6294723', 'longitude' => '-7.9810845',
        ]));
        $this->assertSame(31.6294723, $signalement->fresh()->latitude);

        $this->actingAs($user)->put("/signalements/{$signalement->id}", $this->payload([
            'latitude' => '', 'longitude' => '',
        ]));
        $this->assertNull($signalement->fresh()->latitude);
        $this->assertNull($signalement->fresh()->longitude);
    }

    public function test_out_of_range_coordinates_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/signalements', $this->payload(['latitude' => '91', 'longitude' => '0']))
            ->assertSessionHasErrors('latitude');

        $this->actingAs($user)
            ->post('/signalements', $this->payload(['latitude' => '0', 'longitude' => '181']))
            ->assertSessionHasErrors('longitude');

        $this->assertDatabaseCount('signalements', 0);
    }

    public function test_non_numeric_coordinates_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/signalements', $this->payload(['latitude' => 'abc', 'longitude' => 'def']))
            ->assertSessionHasErrors(['latitude', 'longitude']);
    }

    public function test_latitude_and_longitude_must_be_provided_together(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/signalements', $this->payload(['latitude' => '33.5']))
            ->assertSessionHasErrors('longitude');

        $this->actingAs($user)
            ->post('/signalements', $this->payload(['longitude' => '-7.5']))
            ->assertSessionHasErrors('latitude');
    }

    public function test_show_page_displays_the_location_and_map(): void
    {
        $user = User::factory()->create();
        $signalement = Signalement::factory()->create([
            'user_id' => $user->id, 'latitude' => 33.5731104, 'longitude' => -7.5898434,
        ]);

        $this->actingAs($user)
            ->get("/signalements/{$signalement->id}")
            ->assertOk()
            ->assertSee('Localisation')
            ->assertSee('33.5731104')
            ->assertSee('-7.5898434')
            ->assertSee('map-show', false)
            ->assertSee('openstreetmap.org');
    }

    public function test_show_page_without_coordinates_has_no_map(): void
    {
        $user = User::factory()->create();
        $signalement = Signalement::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get("/signalements/{$signalement->id}")
            ->assertOk()
            ->assertSee('Non renseignée')
            ->assertDontSee('map-show', false);
    }

    public function test_create_form_contains_coordinate_fields_and_map(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/signalements/create')
            ->assertOk()
            ->assertSee('name="latitude"', false)
            ->assertSee('name="longitude"', false)
            ->assertSee('map-picker', false);
    }
}
