<?php

namespace Tests\Feature;

use App\Models\Signalement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminCarteGlobaleTest extends TestCase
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
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_dashboard_contains_global_map(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('id="map-global"', false)
            ->assertSee('Carte globale des signalements');
    }

    public function test_map_receives_pins_with_citizen_info_and_details(): void
    {
        $citoyen = User::factory()->create([
            'name' => 'Fatima Zahra', 'email' => 'fatima@example.com', 'telephone' => '0612345678',
        ]);
        $s = Signalement::factory()->create([
            'user_id' => $citoyen->id, 'titre' => 'Lampadaire cassé',
            'description' => 'Rue sombre depuis une semaine', 'latitude' => 33.5731, 'longitude' => -7.5898,
        ]);

        $response = $this->actingAs($this->admin())->get('/admin/dashboard')->assertOk();

        $pins = $response->viewData('pins');
        $this->assertCount(1, $pins);
        $this->assertSame($s->id, $pins[0]['id']);
        $this->assertSame('Lampadaire cassé', $pins[0]['titre']);
        $this->assertSame('Fatima Zahra', $pins[0]['citoyen']['nom']);
        $this->assertSame('fatima@example.com', $pins[0]['citoyen']['email']);
        $this->assertSame('0612345678', $pins[0]['citoyen']['telephone']);
        $this->assertEqualsWithDelta(33.5731, $pins[0]['lat'], 0.0001);
        $this->assertEqualsWithDelta(-7.5898, $pins[0]['lng'], 0.0001);

        $response->assertSee('Fatima Zahra')->assertSee('Lampadaire');
    }

    public function test_signalements_without_coordinates_are_not_pins_but_are_counted(): void
    {
        Signalement::factory()->create(['latitude' => 33.5, 'longitude' => -7.6]);
        Signalement::factory()->count(2)->create();

        $response = $this->actingAs($this->admin())->get('/admin/dashboard')->assertOk();

        $this->assertCount(1, $response->viewData('pins'));
        $this->assertSame(2, $response->viewData('sansLocalisation'));
    }

    public function test_script_injection_in_titles_is_escaped_in_page_data(): void
    {
        Signalement::factory()->create([
            'titre' => '</script><script>alert(1)</script>', 'latitude' => 33.5, 'longitude' => -7.6,
        ]);

        $this->actingAs($this->admin())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('</script><script>alert(1)', false);
    }

    public function test_citoyen_cannot_see_admin_map(): void
    {
        $user = User::factory()->create();
        $user->assignRole('citoyen');

        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
    }
}
