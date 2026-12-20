@extends('layouts.public')

@section('title', 'Page introuvable')

@section('content')
<section class="err">
    <div class="err__inner">
        <p class="err__code" aria-hidden="true">4<span>0</span>4</p>
        <h1>Oups, cette adresse n'est pas sur la carte.</h1>
        <p>La page que vous cherchez a été déplacée, supprimée, ou l'adresse contient une erreur. Retournez à l'accueil ou explorez la carte des signalements.</p>
        <div class="err__actions">
            <a href="{{ route('home') }}" class="sc-btn sc-btn--primary sc-btn--lg"><x-icon name="home" /> Retour à l'accueil</a>
            <a href="{{ route('carte') }}" class="sc-btn sc-btn--ghost sc-btn--lg"><x-icon name="map" /> Voir la carte</a>
        </div>
    </div>
</section>
@endsection
