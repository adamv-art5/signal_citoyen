@extends('layouts.public')

@section('title', 'À propos')
@section('description', 'Découvrez la mission de SignalCitoyen et l\'équipe qui construit la plateforme.')

@section('content')
<section class="page-hero zellige">
    <div class="sc-container">
        <p class="eyebrow reveal">À propos</p>
        <h1 class="reveal" style="--d:60ms">Rapprocher les habitants et leur ville.</h1>
        <p class="reveal" style="--d:120ms">SignalCitoyen est né d'une idée simple : signaler un problème de voirie, d'éclairage ou de propreté ne devrait pas demander plus de deux minutes, et le suivi devrait être visible par tous.</p>
    </div>
</section>

<section class="sc-section">
    <div class="sc-container">
        <p class="eyebrow reveal">Notre mission</p>
        <h2 class="section-title reveal" style="--d:60ms">Ce qui nous guide.</h2>
        <div class="values">
            <article class="value sc-card sc-card--hover reveal">
                <span class="value__ico"><x-icon name="eye" :size="24" /></span>
                <h3>Transparence</h3>
                <p>Chaque signalement a un statut visible, un historique et, en cas de rejet, un motif clair. Rien n'est caché.</p>
            </article>
            <article class="value sc-card sc-card--hover reveal" style="--d:100ms">
                <span class="value__ico"><x-icon name="zap" :size="24" /></span>
                <h3>Réactivité</h3>
                <p>Un signalement géolocalisé arrive directement aux bonnes personnes, avec la catégorie et la priorité associées.</p>
            </article>
            <article class="value sc-card sc-card--hover reveal" style="--d:200ms">
                <span class="value__ico"><x-icon name="heart" :size="24" /></span>
                <h3>Participation</h3>
                <p>Chaque habitant peut contribuer et voir l'effet concret de son action sur la carte de son quartier.</p>
            </article>
        </div>
    </div>
</section>

<section class="sc-section" style="padding-top:0">
    <div class="sc-container">
        <p class="eyebrow reveal">L'équipe</p>
        <h2 class="section-title reveal" style="--d:60ms">Quatre étudiants, un projet.</h2>
        <p class="section-lead reveal" style="--d:120ms">Le projet a été réparti en quatre parties : espace citoyen, espace agent, administration, et carte interactive avec pages publiques.</p>

        <div class="team">
            @php $gradients = ['linear-gradient(135deg,#1a7f8e,#0b3b43)', 'linear-gradient(135deg,#e3a33b,#b9741a)', 'linear-gradient(135deg,#2e6be6,#173a8c)', 'linear-gradient(135deg,#1e9e62,#0c5d38)']; @endphp
            @foreach($team as $i => $m)
                <article class="member sc-card sc-card--hover reveal" style="--d:{{ $i * 90 }}ms">
                    <div class="member__avatar" style="background:{{ $gradients[$i % 4] }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($m['nom'], 0, 1)) }}</div>
                    <h3>{{ $m['nom'] }}</h3>
                    <p class="member__role">{{ $m['role'] }}</p>
                    <p>{{ $m['mission'] }}</p>
                </article>
            @endforeach
        </div>

        <h3 class="reveal" style="margin-top:56px;font-size:20px">Technologies utilisées</h3>
        <div class="stack reveal">
            @foreach(['Laravel', 'Blade', 'MySQL', 'Spatie Permission', 'Leaflet.js', 'Chart.js'] as $tech)
                <span class="chip">{{ $tech }}</span>
            @endforeach
        </div>

        <div class="cta-band zellige reveal" style="margin-top:64px">
            <div>
                <h2>Envie de voir la plateforme en action ?</h2>
                <p>La carte affiche tous les signalements, avec leur statut en couleur.</p>
            </div>
            <a href="{{ route('carte') }}" class="sc-btn sc-btn--accent sc-btn--lg"><x-icon name="map" /> Ouvrir la carte</a>
        </div>
    </div>
</section>
@endsection
