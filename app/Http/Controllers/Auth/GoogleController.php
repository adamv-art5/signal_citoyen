<?php

namespace App\Http\Controllers\Auth;
use GuzzleHttp\Client;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Spatie\Permission\Models\Role;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! config('services.google.client_id')
            || ! config('services.google.client_secret')
            || ! config('services.google.redirect')) {
            return redirect()->route('login')->withErrors([
                'email' => 'La connexion avec Google n\'est pas configurée. Utilisez votre email et mot de passe.',
            ]);
        }

        return Socialite::driver('google')
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(): RedirectResponse
    {
        if (request()->has('error')) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Connexion avec Google annulée.']);
        }

        try {
               
                        $driver = Socialite::driver('google');

            if (app()->environment('local')) {
                $driver->setHttpClient(new Client(['verify' => false]));
            }

            $googleUser = $driver->user();
        } catch (InvalidStateException $e) {
            report($e);

            return redirect()->route('login')->withErrors([
                'email' => 'Session expirée. Relancez la connexion Google depuis la même adresse '
                    . '(par ex. toujours http://127.0.0.1:8000, sans mélanger avec localhost).',
            ]);
        } catch (\Throwable $e) {
            report($e);

            $message = 'La connexion avec Google a échoué. Veuillez réessayer.';

            if (config('app.debug')) {
                $message .= ' [' . $this->diagnostic($e) . ']';
            }

            return redirect()->route('login')->withErrors(['email' => $message]);
        }

        $email = $googleUser->getEmail();

        if (!$email || data_get($googleUser->user ?? [], 'email_verified') === false) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Votre compte Google n\'a pas d\'adresse email vérifiée.']);
        }

        $email = Str::lower(trim($email));

        $user = User::where('email', $email)->first();

        if (!$user) {
            $user = User::create([
                'name'     => $googleUser->getName() ?: Str::before($email, '@'),
                'email'    => $email,
                'password' => Str::random(40),
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            Role::findOrCreate('citoyen', 'web');
            $user->assignRole('citoyen');
        }

        if ($user->isBanned()) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Votre compte est banni.']);
        }

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function diagnostic(\Throwable $e): string
    {
        $m = $e->getMessage();

        return match (true) {
            str_contains($m, 'invalid_client')   => 'GOOGLE_CLIENT_SECRET ou GOOGLE_CLIENT_ID invalide : recréez/copiez le secret dans Google Cloud Console puis lancez « php artisan config:clear »',
            str_contains($m, 'redirect_uri_mismatch') => 'L\'URI de redirection du .env doit être identique à celle déclarée dans Google Cloud Console',
            str_contains($m, 'invalid_grant')    => 'Code Google expiré ou déjà utilisé : recommencez la connexion',
            str_contains($m, 'cURL error 60')    => 'Certificat SSL introuvable : renseignez GOOGLE_CACERT_PATH ou curl.cainfo dans php.ini',
            default                              => class_basename($e),
        };
    }
}
