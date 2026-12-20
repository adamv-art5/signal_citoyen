{{-- MES SIGNALEMENTS (citoyen). Variable : $signalements (paginée) --}}
<x-app-layout>
    <x-slot name="header"><h2>Mes signalements</h2></x-slot>

    <div class="page-wrap" style="margin-top:18px">
        @if (session('status'))
            <div class="alert alert--ok" role="status"><x-icon name="check-circle" /> {{ session('status') }}</div>
        @endif

        <div class="page-head">
            <p style="margin:0">Retrouvez l'état de chacun de vos signalements.</p>
            <a href="{{ route('signalements.create') }}" class="sc-btn sc-btn--primary"><x-icon name="plus" :size="18" /> Nouveau signalement</a>
        </div>

        <section class="panel">
            <table class="dt">
                <thead><tr><th>ID</th><th>Titre</th><th>Statut</th><th class="right">Actions</th></tr></thead>
                <tbody>
                    @forelse($signalements as $s)
                        <tr>
                            <td data-label="ID" class="id">#{{ $s->id }}</td>
                            <td data-label="Titre"><span class="title">{{ $s->titre }}</span></td>
                            <td data-label="Statut"><x-status-badge :statut="$s->statut" /></td>
                            <td data-label="Actions" class="right">
                                <div class="row-actions">
                                    <a href="{{ route('signalements.show', $s->id) }}" class="sc-btn sc-btn--soft sc-btn--sm">Voir</a>
                                    @can('update', $s)
                                        <a href="{{ route('signalements.edit', $s) }}" class="sc-btn sc-btn--ghost sc-btn--sm"><x-icon name="pencil" :size="15" /> Modifier</a>
                                    @endcan
                                    @can('delete', $s)
                                        <form method="POST" action="{{ route('signalements.destroy', $s) }}" onsubmit="return confirm('Supprimer ce signalement ?');">
                                            @csrf @method('DELETE')
                                            <button class="sc-btn sc-btn--danger-soft sc-btn--sm"><x-icon name="trash" :size="15" /> Supprimer</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty">
                            <span class="empty__ico"><x-icon name="megaphone" :size="28" /></span>
                            <h3>Vous n'avez aucun signalement</h3>
                            <p>Dès que vous en déposerez un, il apparaîtra ici avec son statut.</p>
                            <a href="{{ route('signalements.create') }}" class="sc-btn sc-btn--primary" style="margin-top:12px"><x-icon name="plus" :size="18" /> Ajouter un signalement</a>
                        </div></td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="table-foot"><span></span>{{ $signalements->links() }}</div>
        </section>
    </div>
</x-app-layout>
