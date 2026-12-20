{{-- ÉTAPE 3 : nouveau mot de passe --}}
<x-guest-layout>
    @include('auth._steps', ['step' => 3])

    <div class="auth-head">
        <span class="auth-head__ico"><x-icon name="lock" :size="26" /></span>
        <h1>Nouveau mot de passe</h1>
        <p>Code vérifié ✔ Choisissez maintenant un mot de passe d'au moins 8 caractères.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" data-loading-form novalidate>
        @csrf

        <div>
            <label class="sc-label" for="password">Nouveau mot de passe</label>
            <div class="pw">
                <input class="sc-input" id="password" type="password" name="password" required autofocus autocomplete="new-password" minlength="8"
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button type="button" class="pw__toggle" data-toggle="password" aria-label="Afficher le mot de passe"><x-icon name="eye" :size="20" /></button>
            </div>
            <div class="meter" aria-hidden="true"><span id="meterBar"></span></div>
            <p class="hint" id="meterText">8 caractères minimum. Mélangez lettres, chiffres et symboles.</p>
            @error('password')<p class="sc-error" id="password-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <div style="margin-top:16px">
            <label class="sc-label" for="password_confirmation">Confirmer le mot de passe</label>
            <div class="pw">
                <input class="sc-input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                <button type="button" class="pw__toggle" data-toggle="password_confirmation" aria-label="Afficher la confirmation"><x-icon name="eye" :size="20" /></button>
            </div>
            <p class="sc-error" id="matchMsg" role="alert" hidden>Les deux mots de passe ne sont pas identiques.</p>
        </div>

        <button type="submit" class="sc-btn sc-btn--primary sc-btn--lg" style="width:100%;margin-top:22px">
            Enregistrer le mot de passe <x-icon name="check-circle" :size="18" />
        </button>
    </form>

    <script>
    (function () {
      var pw = document.getElementById('password'), cf = document.getElementById('password_confirmation');
      var bar = document.getElementById('meterBar'), txt = document.getElementById('meterText'), msg = document.getElementById('matchMsg');

      // Afficher / masquer
      document.querySelectorAll('[data-toggle]').forEach(function (b) {
        b.addEventListener('click', function () {
          var f = document.getElementById(b.getAttribute('data-toggle'));
          var show = f.type === 'password'; f.type = show ? 'text' : 'password';
          b.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        });
      });

      // Force du mot de passe (indicatif)
      var levels = [['0%', '#d5424a', 'Trop court'], ['25%', '#d5424a', 'Faible'], ['50%', '#e9a81c', 'Moyen'], ['75%', '#2e6be6', 'Bon'], ['100%', '#1e9e62', 'Excellent']];
      pw.addEventListener('input', function () {
        var v = pw.value, s = 0;
        if (v.length >= 8) s++; if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++; if (/\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++;
        if (v.length < 8) s = v.length ? 0 : 0;
        var l = levels[s]; bar.style.width = v ? l[0] : '0'; bar.style.background = l[1];
        txt.textContent = v ? 'Force : ' + l[2] : '8 caractères minimum. Mélangez lettres, chiffres et symboles.';
        check();
      });
      function check() { msg.hidden = !(cf.value && cf.value !== pw.value); }
      cf.addEventListener('input', check);
    })();
    </script>
</x-guest-layout>
