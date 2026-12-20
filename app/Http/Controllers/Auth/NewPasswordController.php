<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

/** ÉTAPE 3 du "mot de passe oublié" : choisir le nouveau mot de passe (après le bon code). */
class NewPasswordController extends Controller
{
    /** Le code doit avoir été validé il y a moins de 15 minutes. */
    private const VALIDITE_MINUTES = 15;

    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->etapeAutorisee($request)) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-password');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $this->etapeAutorisee($request)) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Votre demande a expiré. Recommencez.']);
        }

        $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $email = $request->session()->get('reset.email');
        $user = User::where('email', $email)->first();

        if (! $user) {
            return redirect()->route('password.request');
        }

        $user->forceFill([
            'password'       => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($user));

        // Le code ne sert qu'une fois : on supprime tout
        DB::table('password_reset_codes')->where('email', $email)->delete();
        $request->session()->forget(['reset.email', 'reset.verified']);

        return redirect()->route('login')->with('status', 'Mot de passe modifié. Vous pouvez vous connecter.');
    }

    /** Vrai seulement si le bon code a été saisi (session + base de données). */
    private function etapeAutorisee(Request $request): bool
    {
        $email = $request->session()->get('reset.email');
        if (! $email || ! $request->session()->get('reset.verified')) {
            return false;
        }

        $ligne = DB::table('password_reset_codes')->where('email', $email)->first();

        return $ligne
            && $ligne->verified_at
            && now()->lessThan(\Illuminate\Support\Carbon::parse($ligne->verified_at)->addMinutes(self::VALIDITE_MINUTES));
    }
}
