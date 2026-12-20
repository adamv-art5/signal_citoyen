<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/** ÉTAPE 2 du "mot de passe oublié" : vérification du code à 6 chiffres. */
class PasswordCodeController extends Controller
{
    public const MAX_ESSAIS = 5;

    public function show(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('reset.email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        $ligne = DB::table('password_reset_codes')->where('email', $email)->first();

        return view('auth.verify-code', [
            'emailMasque'  => $this->masquer($email),
            // secondes restantes avant de pouvoir renvoyer un code (pour le compte à rebours)
            'attenteRenvoi' => $ligne
                ? max(0, PasswordResetLinkController::RESEND_SECONDS - (int) now()->diffInSeconds($ligne->updated_at, true))
                : 0,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $email = $request->session()->get('reset.email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'Saisissez le code reçu par e-mail.',
            'code.digits'   => 'Le code contient exactement 6 chiffres.',
        ]);

        $ligne = DB::table('password_reset_codes')->where('email', $email)->first();

        if (! $ligne || now()->greaterThan($ligne->expires_at)) {
            return back()->withErrors(['code' => 'Ce code a expiré. Demandez-en un nouveau.']);
        }

        if ($ligne->attempts >= self::MAX_ESSAIS) {
            return back()->withErrors(['code' => 'Trop d\'essais. Demandez un nouveau code.']);
        }

        if (! Hash::check($request->input('code'), $ligne->code_hash)) {
            DB::table('password_reset_codes')->where('email', $email)->increment('attempts');
            $restants = self::MAX_ESSAIS - ($ligne->attempts + 1);

            return back()->withErrors(['code' => $restants > 0
                ? "Code incorrect. Il vous reste $restants essai" . ($restants > 1 ? 's' : '') . '.'
                : 'Code incorrect. Demandez un nouveau code.']);
        }

        // Bon code : on marque la ligne comme vérifiée (le mot de passe pourra être changé)
        DB::table('password_reset_codes')->where('email', $email)->update(['verified_at' => now()]);
        $request->session()->put('reset.verified', true);
        $request->session()->regenerate(false); // nouvel identifiant de session (sécurité)

        return redirect()->route('password.reset');
    }

    /** jean.dupont@gmail.com -> j*********@gmail.com */
    private function masquer(string $email): string
    {
        [$nom, $domaine] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($nom, 0, 1) . str_repeat('•', max(2, min(8, mb_strlen($nom) - 1))) . '@' . $domaine;
    }
}
