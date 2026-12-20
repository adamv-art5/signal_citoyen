<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'citoyen', 'guard_name' => 'web']);
    }

    private function fakeGoogleUser(string $email = 'nouveau@example.com', string $name = 'Nouvel Utilisateur', array $raw = []): void
    {
        $googleUser = (new SocialiteUser)->map([
            'id'    => '1234567890',
            'name'  => $name,
            'email' => $email,
        ]);
        $googleUser->user = array_merge(['email' => $email, 'email_verified' => true], $raw);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_redirect_sends_the_visitor_to_google(): void
    {
        config([
            'services.google.client_id'     => 'client-id-test',
            'services.google.client_secret' => 'secret-test',
            'services.google.redirect'      => 'http://localhost/auth/google/callback',
        ]);

        $response = $this->get('/auth/google');

        $response->assertRedirect();
        $location = $response->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/', $location);
        $this->assertStringContainsString('client_id=client-id-test', $location);
        $this->assertStringContainsString(rawurlencode('http://localhost/auth/google/callback'), $location);
    }

    public function test_google_config_is_read_from_env_variables(): void
    {
        $this->assertArrayHasKey('client_id', config('services.google'));
        $this->assertArrayHasKey('client_secret', config('services.google'));
        $this->assertArrayHasKey('redirect', config('services.google'));
    }

    public function test_callback_creates_a_new_user_with_citoyen_role_and_logs_in(): void
    {
        $this->fakeGoogleUser('nouveau@example.com', 'Nouvel Utilisateur');

        $this->get('/auth/google/callback')->assertRedirect('/dashboard');

        $user = User::where('email', 'nouveau@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('Nouvel Utilisateur', $user->name);
        $this->assertTrue($user->hasRole('citoyen'));
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_callback_creates_the_citoyen_role_if_it_does_not_exist_yet(): void
    {
        Role::where('name', 'citoyen')->delete();
        $this->fakeGoogleUser('premier@example.com');

        $this->get('/auth/google/callback');

        $this->assertTrue(User::where('email', 'premier@example.com')->first()->hasRole('citoyen'));
    }

    public function test_callback_logs_in_existing_user_without_creating_a_duplicate(): void
    {
        $existant = User::factory()->create(['email' => 'existant@example.com', 'name' => 'Nom Local']);
        $this->fakeGoogleUser('existant@example.com', 'Nom Google');

        $this->get('/auth/google/callback')->assertRedirect('/dashboard');

        $this->assertSame(1, User::where('email', 'existant@example.com')->count());
        $this->assertAuthenticatedAs($existant);
        $this->assertSame('Nom Local', $existant->fresh()->name);
    }

    public function test_existing_admin_keeps_admin_role_and_does_not_become_citoyen(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->assignRole('admin');
        $this->fakeGoogleUser('admin@example.com');

        $this->get('/auth/google/callback');

        $this->assertAuthenticatedAs($admin);
        $this->assertTrue($admin->fresh()->hasRole('admin'));
        $this->assertFalse($admin->fresh()->hasRole('citoyen'));
    }

    public function test_existing_user_without_role_is_not_given_a_role(): void
    {
        $user = User::factory()->create(['email' => 'sansrole@example.com']);
        $this->fakeGoogleUser('sansrole@example.com');

        $this->get('/auth/google/callback');

        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->fresh()->hasRole('citoyen'));
    }

    public function test_callback_refuses_an_unverified_google_email(): void
    {
        $this->fakeGoogleUser('nonverifie@example.com', 'X', ['email_verified' => false]);

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'nonverifie@example.com']);
    }

    public function test_callback_refuses_banned_user(): void
    {
        $banni = User::factory()->create(['email' => 'banni@example.com']);
        $banni->forceFill(['is_banned' => true])->save();
        $this->fakeGoogleUser('banni@example.com');

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_callback_failure_redirects_to_login_with_an_error(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andThrow(new \RuntimeException('Invalid state'));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logged_in_user_cannot_use_the_google_routes(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/auth/google')
            ->assertRedirect('/dashboard');
    }

    public function test_login_and_register_pages_show_the_google_button(): void
    {
        $this->get('/login')->assertOk()->assertSee(route('auth.google.redirect'));
        $this->get('/register')->assertOk()->assertSee(route('auth.google.redirect'));
    }
}
