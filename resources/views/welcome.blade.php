@extends('layouts.public')

@section('title', 'Signalez, suivez, résolvez')

@section('content')

<section class="hero">
    <div class="sc-container hero__grid">
        <div>
            <p class="hero__badge reveal"><i><x-icon name="map-pin" :size="14" /></i> Votre quartier, vos signalements</p>
            <h1 class="reveal" style="--d:80ms">Un problème dans la rue ? <em>Signalez-le</em>, on s'en occupe.</h1>
            <p class="hero__lead reveal" style="--d:160ms">
                SignalCitoyen relie les habitants et les services de la ville : placez un problème sur la carte,
                suivez sa prise en charge et soyez prévenu dès qu'il est résolu.
            </p>
            <div class="hero__cta reveal" style="--d:240ms">
                <a href="{{ route('signaler') }}" class="sc-btn sc-btn--primary sc-btn--lg">
                    <x-icon name="megaphone" /> Signaler un problème
                </a>
                <a href="{{ route('carte') }}" class="sc-btn sc-btn--ghost sc-btn--lg">
                    <x-icon name="map" /> Voir la carte
                </a>
            </div>
            <p class="hero__trust reveal" style="--d:320ms">
                <span><x-icon name="check-circle" :size="18" /> Gratuit</span>
                <span><x-icon name="check-circle" :size="18" /> Suivi en temps réel</span>
                <span><x-icon name="check-circle" :size="18" /> Notification à chaque changement</span>
            </p>
        </div>

        <div class="hero-visual reveal" style="--d:200ms" aria-hidden="true">
            <div class="hero-visual__map">
                <svg viewBox="0 0 520 530" preserveAspectRatio="xMidYMid slice">
                    <rect width="520" height="530" fill="#e8efe9"/>
                    <path d="M-10 430 C 90 395 170 455 265 432 S 440 380 540 418 L540 540 L-10 540Z" fill="#cde2ea"/>
                    <rect x="338" y="44" width="150" height="112" rx="20" fill="#cfe5d3"/>
                    <rect x="34" y="262" width="118" height="92" rx="18" fill="#d6e8d6"/>
                    <g fill="#f5f2ea">
                        <rect x="20" y="30" width="80" height="62" rx="8"/><rect x="150" y="34" width="150" height="58" rx="8"/>
                        <rect x="20" y="150" width="80" height="70" rx="8"/><rect x="150" y="150" width="70" height="80" rx="8"/>
                        <rect x="240" y="150" width="60" height="64" rx="8"/><rect x="350" y="180" width="130" height="50" rx="8"/>
                        <rect x="180" y="290" width="110" height="96" rx="8"/><rect x="340" y="290" width="140" height="70" rx="8"/>
                        <rect x="20" y="380" width="80" height="40" rx="8"/>
                    </g>
                    <g stroke="#fff" stroke-width="15" fill="none" stroke-linecap="round">
                        <path d="M-10 118 H540"/><path d="M-10 258 L540 226"/><path d="M122 -10 V440"/><path d="M322 -10 L300 440"/><path d="M-10 372 L330 352"/>
                    </g>
                    <g stroke="#fff" stroke-width="7" fill="none" stroke-linecap="round" opacity=".9">
                        <path d="M230 118 V258"/><path d="M420 -10 V232"/><path d="M122 330 H300"/>
                    </g>
                    <path d="M122 118 L122 250 L300 238" stroke="#1a7f8e" stroke-width="4" stroke-linecap="round" stroke-dasharray="1 11" fill="none"/>
                </svg>
            </div>

            <span class="hero-pin hero-pin--float" style="left:23%;top:24%"><span class="pin pin--resolu"></span></span>
            <span class="hero-pin hero-pin--float" style="left:58%;top:44%"><span class="pin pin--en_cours"></span></span>
            <span class="hero-pin hero-pin--float" style="left:76%;top:19%"><span class="pin pin--en_attente"></span></span>
            <span class="hero-pin hero-pin--float" style="left:36%;top:66%"><span class="pin pin--rejete"></span></span>
            <span class="hero-pin hero-pin--float" style="left:84%;top:70%"><span class="pin pin--resolu"></span></span>

            <div class="hero-card hero-card--a sc-glass" style="left:-18px;top:10%">
                <span class="hero-card__ico" style="background:var(--st-resolu)"><x-icon name="check-circle" /></span>
                <div><strong>Nid-de-poule réparé</strong><small>Résolu en 2 jours</small></div>
            </div>
            <div class="hero-card hero-card--b sc-glass" style="right:-14px;bottom:9%">
                <span class="hero-card__ico" style="background:var(--st-en_cours)"><x-icon name="wrench" /></span>
                <div><strong>Lampadaire en panne</strong><small>Équipe en route</small></div>
            </div>
        </div>
    </div>
</section>

<section class="stats" aria-label="Chiffres clés">
    <div class="sc-container">
        <div class="stats__grid sc-glass reveal">
            <div class="stat">
                <span class="stat__ico" style="background:var(--brand-50);color:var(--brand-600)"><x-icon name="megaphone" :size="26" /></span>
                <div><div class="stat__num" data-count="{{ $stats['total'] }}">{{ $stats['total'] }}</div><div class="stat__label">signalements déposés</div></div>
            </div>
            <div class="stat">
                <span class="stat__ico" style="background:#ddf4e8;color:var(--st-resolu)"><x-icon name="check-circle" :size="26" /></span>
                <div><div class="stat__num" data-count="{{ $stats['resolus'] }}">{{ $stats['resolus'] }}</div><div class="stat__label">problèmes résolus</div></div>
            </div>
            <div class="stat">
                <span class="stat__ico" style="background:#e3ecfd;color:var(--st-en_cours)"><x-icon name="wrench" :size="26" /></span>
                <div><div class="stat__num" data-count="{{ $stats['en_cours'] }}">{{ $stats['en_cours'] }}</div><div class="stat__label">en cours de traitement</div></div>
            </div>
        </div>
    </div>
</section>

<section class="sc-section">
    <div class="sc-container">
        <p class="eyebrow reveal">Comment ça marche</p>
        <h2 class="section-title reveal" style="--d:60ms">Trois étapes, zéro paperasse.</h2>
        <p class="section-lead reveal" style="--d:120ms">Du signalement à la résolution, tout se passe en ligne et vous gardez la main sur le suivi.</p>

        <div class="steps">
            <article class="step sc-card sc-card--hover reveal">
                <span class="step__ico"><x-icon name="map-pin" :size="26" /></span>
                <h3>Localisez</h3>
                <p>Décrivez le problème, choisissez une catégorie et placez-le précisément sur la carte, ou utilisez votre position GPS.</p>
            </article>
            <article class="step sc-card sc-card--hover reveal" style="--d:100ms">
                <span class="step__ico"><x-icon name="eye" :size="26" /></span>
                <h3>Suivez</h3>
                <p>Un agent prend en charge votre signalement. Chaque changement de statut vous est notifié et reste visible sur la carte.</p>
            </article>
            <article class="step sc-card sc-card--hover reveal" style="--d:200ms">
                <span class="step__ico"><x-icon name="shield-check" :size="26" /></span>
                <h3>Constatez</h3>
                <p>Le problème est résolu ou rejeté avec un motif clair. L'historique complet est conservé, en toute transparence.</p>
            </article>
        </div>
    </div>
</section>

<section class="dark-band zellige sc-section">
    <div class="sc-container dark-band__grid">
        <div>
            <p class="eyebrow reveal">Transparence</p>
            <h2 class="section-title reveal" style="--d:60ms">Un code couleur, un statut, une carte.</h2>
            <p class="section-lead reveal" style="--d:120ms">Chaque épingle de la carte reprend la couleur du statut du signalement. En un coup d'œil, vous savez où en est votre quartier.</p>
            <div class="reveal" style="margin-top:30px;--d:180ms">
                <a href="{{ route('carte') }}" class="sc-btn sc-btn--accent sc-btn--lg"><x-icon name="map" /> Explorer la carte</a>
            </div>
        </div>
        <div class="legend">
            <div class="legend__item reveal"><span class="legend__dot" style="background:var(--st-en_attente)"></span><div><strong>En attente</strong><span>Le signalement est reçu, il attend d'être pris en charge.</span></div></div>
            <div class="legend__item reveal" style="--d:80ms"><span class="legend__dot" style="background:var(--st-en_cours)"></span><div><strong>En cours</strong><span>Une équipe travaille sur le problème.</span></div></div>
            <div class="legend__item reveal" style="--d:160ms"><span class="legend__dot" style="background:var(--st-resolu)"></span><div><strong>Résolu</strong><span>Le problème est réglé. Merci pour votre vigilance !</span></div></div>
            <div class="legend__item reveal" style="--d:240ms"><span class="legend__dot" style="background:var(--st-rejete)"></span><div><strong>Rejeté</strong><span>Le signalement ne peut pas être traité, un motif est indiqué.</span></div></div>
        </div>
    </div>
</section>

<section class="sc-section" style="padding-bottom:0">
    <div class="sc-container">
        @if($categories->isNotEmpty())
            <p class="eyebrow reveal">Ce que vous pouvez signaler</p>
            <h2 class="section-title reveal" style="--d:60ms">Toute la vie du quartier.</h2>
            <div class="chips reveal" style="--d:120ms">
                @foreach($categories as $categorie)
                    <span class="chip"><x-icon name="map-pin" :size="16" style="color:var(--brand-600)" /> {{ $categorie->nom }}</span>
                @endforeach
            </div>
        @endif

        <div class="cta-band zellige reveal" style="margin-top:64px">
            <div>
                <h2>Prêt à améliorer votre quartier ?</h2>
                <p>Créez un compte en une minute et déposez votre premier signalement.</p>
            </div>
            <a href="{{ route('signaler') }}" class="sc-btn sc-btn--accent sc-btn--lg"><x-icon name="megaphone" /> Signaler un problème</a>
        </div>
    </div>
</section>
@endsection
