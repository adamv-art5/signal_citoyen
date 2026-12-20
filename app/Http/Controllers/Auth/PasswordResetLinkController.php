<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetCode;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * ÉTAPE 1 du "mot de passe oublié" : l'utilisateur donne son e-mail,
 * on lui envoie un code à 6 chiffres (valable 10 minutes).
 * (Le nom de la classe est gardé pour ne pas changer les routes de Breeze.)
 */
class PasswordResetLinkController extends Controller
{
    public const CODE_MINUTES = 10;   // durée de vie du code
    public const RESEND_SECONDS = 60; // délai avant de pouvoir renvoyer un code

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $request->validate(['email' => ['required', 'email', 'max:255']]);

        $email = $request->input('email');

        $envoye = $this->envoyerCode($email);
        if ($envoye === 'erreur') {
            return back()->withInput()->withErrors(['email' => "L'e-mail n'a pas pu être envoyé. Réessayez dans un instant."]);
        }

        // On garde l'e-mail en session pour les étapes suivantes
        $request->session()->put('reset.email', $email);

        // Même réponse que l'e-mail existe ou non (on ne révèle pas qui a un compte)
        return redirect()->route('password.code')
            ->with('status', 'Si un compte existe pour cette adresse, un code vient d\'être envoyé.');
    }

    /** ÉTAPE 2 (renvoi) : renvoyer un nouveau code. */
    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get('reset.email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        $ligne = DB::table('password_reset_codes')->where('email', $email)->first();
        if ($ligne && Carbon::parse($ligne->updated_at)->diffInSeconds(now(), true) < self::RESEND_SECONDS) {
            return back()->withErrors(['code' => 'Patientez quelques secondes avant de demander un nouveau code.']);
        }

        if ($this->envoyerCode($email) === 'erreur') {
            return back()->withErrors(['code' => "L'e-mail n'a pas pu être envoyé. Réessayez dans un instant."]);
        }

        return back()->with('status', 'Un nouveau code vient d\'être envoyé.');
    }

    /**
     * Génère le code, le stocke haché et l'envoie par e-mail.
     * Retourne 'ok', 'inconnu' (aucun compte : on ne fait rien) ou 'erreur'.
     */
    private function envoyerCode(string $email): string
    {
        $user = User::where('email', $email)->first();
        if (! $user) {
            return 'inconnu';
        }

        // random_int = aléatoire sûr ; str_pad garde les zéros du début (ex. 004821)
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_codes')->updateOrInsert(
            ['email' => $email],
            [
                'code_hash'   => Hash::make($code),
                'attempts'    => 0,
                'expires_at'  => now()->addMinutes(self::CODE_MINUTES),
                'verified_at' => null,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]
        );

        try {
            Mail::to($email)->send(new PasswordResetCode($code, $user->name, self::CODE_MINUTES));
        } catch (Throwable $e) {
            Log::error('Envoi du code de réinitialisation impossible : ' . $e->getMessage());
            return 'erreur';
        }

        return 'ok';
    }
}
