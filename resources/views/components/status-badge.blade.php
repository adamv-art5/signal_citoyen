@props(['statut'])
@php
    $labels = ['en_attente' => 'En attente', 'en_cours' => 'En cours', 'resolu' => 'Résolu', 'rejete' => 'Rejeté'];
@endphp
<span {{ $attributes->merge(['class' => 'sc-badge sc-badge--' . $statut]) }}>{{ $labels[$statut] ?? $statut }}</span>
