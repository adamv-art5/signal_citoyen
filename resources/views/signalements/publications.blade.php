<x-app-layout>
    <x-slot name="header">
        <h2>Fil Citoyen</h2>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 space-y-5">
        @forelse($signalements as $signalement)
            <article class="sc-card overflow-hidden flex flex-col md:flex-row">
                <div class="md:w-1/3 md:shrink-0 bg-gray-100 flex items-center justify-center min-h-[200px]">
                    @if($signalement->photo_path)
                        <img src="{{ route('image.show', $signalement->photo_path) }}"
                             alt="Photo du signalement" class="w-full h-full max-h-72 object-cover">
                    @else
                        <span class="text-gray-500 font-semibold">Pas de photo</span>
                    @endif
                </div>

                <div class="p-6 flex-1 min-w-0">
                    <div class="flex justify-between items-start gap-3 mb-2">
                        <span class="text-xs font-bold uppercase text-teal-700 tracking-wider">
                            {{ $signalement->categorie->nom ?? 'Général' }}
                        </span>
                        <x-status-badge :statut="$signalement->statut" />
                    </div>

                    <h3 class="text-xl font-bold text-gray-900 mb-2 break-words">{{ $signalement->titre }}</h3>
                    <p class="text-gray-600 mb-4 line-clamp-3 break-words">{{ $signalement->description }}</p>

                    <div class="text-sm text-gray-500 space-y-1 mb-5">
                        <p>📍 {{ $signalement->adresse }}</p>
                        <p>👤 {{ $signalement->user->name ?? 'Citoyen' }} · 📅 {{ $signalement->created_at->format('d/m/Y') }}</p>
                        <p>💬 {{ $signalement->commentaires_count }} commentaire(s)</p>
                    </div>

                    <a href="{{ route('signalements.show', $signalement) }}" class="sc-btn sc-btn--primary sc-btn--sm">
                        Voir et commenter
                    </a>
                </div>
            </article>
        @empty
            <div class="sc-card p-8 text-center text-gray-500">Aucun signalement pour le moment.</div>
        @endforelse

        {{ $signalements->links() }}
    </div>
</x-app-layout>
