<?php

namespace Tests\Feature\Auth;

use App\Mail\PasswordResetCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Mot de passe oublié par code à 6 chiffres. */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function demanderCode(User $user): string
    {
        Mail::fake();
        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect(route('password.code'));

        $code = null;
        Mail::assertSent(PasswordResetCode::class, function ($mail) use (&$code) {
            $code = $mail->code;
            return true;
        });

        return $code;
    }

    public function test_les_ecrans_s_affichent(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Mot de passe oublié');
    }

    public function test_un_code_a_6_chiffres_est_envoye_par_email(): void
    {
        $user = User::factory()->create();
        $code = $this->demanderCode($user);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertTrue(Hash::check($code, DB::table('password_reset_codes')->value('code_hash')));
    }

    public function test_email_inconnu_meme_reponse_et_aucun_mail(): void
    {
        Mail::fake();
        $this->post('/forgot-password', ['email' => 'inconnu@example.com'])->assertRedirect(route('password.code'));
        Mail::assertNothingSent();
    }

    public function test_flux_complet_change_le_mot_de_passe(): void
    {
        $user = User::factory()->create();
        $code = $this->demanderCode($user);

        $this->post('/forgot-password/code', ['code' => $code])->assertRedirect(route('password.reset'));
        $this->get('/reset-password')->assertOk();

        $this->post('/reset-password', ['password' => 'NouveauMdp123!', 'password_confirmation' => 'NouveauMdp123!'])
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NouveauMdp123!', $user->fresh()->password));
        $this->assertDatabaseCount('password_reset_codes', 0);
    }

    public function test_mauvais_code_refuse_et_limite_a_5_essais(): void
    {
        $user = User::factory()->create();
        $code = $this->demanderCode($user);
        $faux = $code === '123456' ? '654321' : '123456';

        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password/code', ['code' => $faux])->assertSessionHasErrors('code');
        }
        // 6e essai avec le BON code : refusé car trop d'essais
        $this->post('/forgot-password/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->get('/reset-password')->assertRedirect(route('password.request'));
    }

    public function test_code_expire_refuse(): void
    {
        $user = User::factory()->create();
        $code = $this->demanderCode($user);

        DB::table('password_reset_codes')->update(['expires_at' => now()->subMinute()]);

        $this->post('/forgot-password/code', ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_impossible_d_atteindre_le_nouveau_mot_de_passe_sans_code(): void
    {
        $this->get('/reset-password')->assertRedirect(route('password.request'));
        $this->post('/reset-password', ['password' => 'NouveauMdp123!', 'password_confirmation' => 'NouveauMdp123!'])
            ->assertRedirect(route('password.request'));
    }

    public function test_renvoi_trop_rapide_refuse(): void
    {
        $user = User::factory()->create();
        $this->demanderCode($user);

        $this->post('/forgot-password/resend')->assertSessionHasErrors('code');
    }
}
