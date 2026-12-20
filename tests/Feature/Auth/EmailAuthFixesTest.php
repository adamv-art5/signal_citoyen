<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmailAuthFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_accepts_uppercase_email_and_stores_it_lowercase(): void
    {
        $this->post('/register', [
            'name' => 'Test', 'email' => '  Test.User@Gmail.COM ',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'test.user@gmail.com']);
    }

    public function test_registered_user_gets_citoyen_role(): void
    {
        $this->post('/register', [
            'name' => 'Test', 'email' => 'citoyen@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ]);

        $this->assertTrue(User::where('email', 'citoyen@example.com')->first()->hasRole('citoyen'));
    }

    public function test_login_is_case_insensitive_on_email(): void
    {
        User::factory()->create(['email' => 'abc@example.com']);

        $this->post('/login', ['email' => ' ABC@Example.com ', 'password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_wrong_password_shows_french_message_not_a_translation_key(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'mauvais'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Adresse email ou mot de passe incorrect.']);
    }

    public function test_banned_user_is_kicked_out_after_email_login(): void
    {
        Role::firstOrCreate(['name' => 'citoyen', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->forceFill(['is_banned' => true, 'ban_reason' => 'Spam'])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/dashboard')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_google_redirect_without_configuration_shows_clear_message(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get('/auth/google')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
    }

    public function test_google_ssl_verify_falls_back_to_default_when_cacert_missing(): void
    {
        $this->assertNotSame(
            'C:/Users/YLS/.config/herd-lite/bin/cacert.pem',
            config('services.google.guzzle.verify')
        );
        $this->assertTrue(
            config('services.google.guzzle.verify') === true
            || is_file(config('services.google.guzzle.verify'))
        );
    }
}
