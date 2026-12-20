{{-- ÉTAPE 1 : saisie de l'e-mail --}}
<x-guest-layout>
    @include('auth._steps', ['step' => 1])

    <div class="auth-head">
        <span class="auth-head__ico"><x-icon name="mail" :size="26" /></span>
        <h1>Mot de passe oublié ?</h1>
        <p>Pas de panique. Entrez l'adresse e-mail de votre compte : nous vous envoyons un code à 6 chiffres pour choisir un nouveau mot de passe.</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" data-loading-form novalidate>
        @csrf

        <div>
            <label class="sc-label" for="email">Adresse e-mail</label>
            <input class="sc-input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   autocomplete="email" inputmode="email" placeholder="vous@exemple.com"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p class="sc-error" id="email-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="sc-btn sc-btn--primary sc-btn--lg" style="width:100%;margin-top:20px">
            Envoyer le code <x-icon name="arrow-right" :size="18" />
        </button>
    </form>

    <p class="auth-foot"><a href="{{ route('login') }}"><x-icon name="arrow-left" :size="16" /> Retour à la connexion</a></p>
</x-guest-layout>
