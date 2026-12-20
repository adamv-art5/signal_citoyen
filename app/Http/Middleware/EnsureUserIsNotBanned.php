<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotBanned
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isBanned()) {
            $message = 'Votre compte est banni.';

            if ($user->ban_reason) {
                $message .= ' Raison : ' . $user->ban_reason . '.';
            }

            if ($user->banned_until) {
                $message .= ' Jusqu\'au ' . $user->banned_until->format('d/m/Y H:i') . '.';
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}