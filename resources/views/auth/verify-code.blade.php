{{-- ÉTAPE 2 : saisie du code à 6 chiffres --}}
<x-guest-layout>
    @include('auth._steps', ['step' => 2])

    <div class="auth-head">
        <span class="auth-head__ico"><x-icon name="shield-check" :size="26" /></span>
        <h1>Vérifiez votre e-mail</h1>
        <p>Nous avons envoyé un code à 6 chiffres à <strong>{{ $emailMasque }}</strong>. Il est valable 10 minutes.</p>
    </div>

    @if(session('status'))
        <div class="auth-alert auth-alert--ok" role="status"><x-icon name="check-circle" :size="18" /> {{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.code.verify') }}" id="codeForm" data-loading-form novalidate>
        @csrf

        <label class="sc-label" for="code">Code de vérification</label>

        {{-- Sans JavaScript : un simple champ. Avec JavaScript : 6 cases (voir le script en bas) --}}
        <input class="sc-input otp-fallback" id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}"
               maxlength="6" autocomplete="one-time-code" placeholder="000000" required autofocus
               @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
        <div class="otp" id="otp" hidden role="group" aria-label="Code à 6 chiffres"></div>

        @error('code')<p class="sc-error" id="code-error" role="alert">{{ $message }}</p>@enderror

        <button type="submit" class="sc-btn sc-btn--primary sc-btn--lg" style="width:100%;margin-top:22px">
            Vérifier le code <x-icon name="arrow-right" :size="18" />
        </button>
    </form>

    <div class="resend">
        <form method="POST" action="{{ route('password.code.resend') }}" id="resendForm">
            @csrf
            <span>Vous n'avez rien reçu ?</span>
            <button type="submit" class="link-btn" id="resendBtn" data-wait="{{ $attenteRenvoi }}">Renvoyer le code</button>
            <span id="resendTimer" aria-live="polite"></span>
        </form>
        <p class="hint">Pensez à vérifier vos courriers indésirables (spam).</p>
    </div>

    <p class="auth-foot"><a href="{{ route('password.request') }}"><x-icon name="arrow-left" :size="16" /> Changer d'adresse e-mail</a></p>

    <script>
    (function () {
      var input = document.getElementById('code');
      var otp = document.getElementById('otp');
      var form = document.getElementById('codeForm');
      var hasError = {{ $errors->has('code') ? 'true' : 'false' }};
      var cells = [];

      /* --- Les 6 cases (amélioration progressive) --- */
      input.style.display = 'none'; input.removeAttribute('autofocus');
      otp.hidden = false;
      for (var i = 0; i < 6; i++) {
        var c = document.createElement('input');
        c.type = 'text'; c.inputMode = 'numeric'; c.maxLength = 1; c.className = 'otp__cell' + (hasError ? ' is-error' : '');
        c.setAttribute('aria-label', 'Chiffre ' + (i + 1));
        c.autocomplete = i === 0 ? 'one-time-code' : 'off';
        otp.appendChild(c); cells.push(c);
      }
      cells[0].focus();

      function sync() {
        input.value = cells.map(function (c) { return c.value; }).join('');
        cells.forEach(function (c) { c.classList.toggle('is-filled', c.value !== ''); c.classList.remove('is-error'); });
        if (input.value.length === 6) { form.requestSubmit(); }   // envoi automatique au 6e chiffre
      }
      function fill(digits) {
        digits.split('').slice(0, 6).forEach(function (d, k) { cells[k].value = d; });
        sync(); cells[Math.min(digits.length, 5)].focus();
      }

      cells.forEach(function (c, i) {
        c.addEventListener('input', function () {
          var v = c.value.replace(/\D/g, '');
          if (v.length > 1) { fill(v); return; }          // plusieurs chiffres d'un coup (saisie auto du téléphone)
          c.value = v; sync();
          if (v && i < 5) cells[i + 1].focus();
        });
        c.addEventListener('keydown', function (e) {
          if (e.key === 'Backspace' && !c.value && i > 0) { cells[i - 1].value = ''; cells[i - 1].focus(); sync(); }
          if (e.key === 'ArrowLeft' && i > 0) cells[i - 1].focus();
          if (e.key === 'ArrowRight' && i < 5) cells[i + 1].focus();
        });
        c.addEventListener('focus', function () { c.select(); });
        c.addEventListener('paste', function (e) {         // coller le code complet
          e.preventDefault();
          fill((e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, ''));
        });
      });

      /* --- Compte à rebours avant de pouvoir renvoyer le code --- */
      var btn = document.getElementById('resendBtn');
      var timer = document.getElementById('resendTimer');
      var left = parseInt(btn.getAttribute('data-wait'), 10) || 0;
      function tick() {
        if (left > 0) { btn.disabled = true; timer.textContent = '(' + left + ' s)'; left--; setTimeout(tick, 1000); }
        else { btn.disabled = false; timer.textContent = ''; }
      }
      tick();
    })();
    </script>
</x-guest-layout>
