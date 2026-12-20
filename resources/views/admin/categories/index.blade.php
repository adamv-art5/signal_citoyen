{{-- CATÉGORIES (admin). Variable : $categories (paginée, avec signalements_count) --}}
<x-app-layout>
    <x-slot name="header"><h2>Catégories</h2></x-slot>

    <div class="page-wrap" style="margin-top:18px">
        @if (session('status'))<div class="alert alert--ok" role="status"><x-icon name="check-circle" /> {{ session('status') }}</div>@endif
        @if ($errors->has('categorie'))<div class="alert alert--err" role="alert"><x-icon name="alert" /> {{ $errors->first('categorie') }}</div>@endif

        <div class="page-head">
            <p style="margin:0">Les catégories proposées aux citoyens dans le formulaire de signalement.</p>
            <a href="{{ route('admin.categories.create') }}" class="sc-btn sc-btn--primary"><x-icon name="plus" :size="18" /> Nouvelle catégorie</a>
        </div>

        <section class="panel">
            <table class="dt">
                <thead><tr><th>Nom</th><th>Description</th><th>Signalements</th><th>Statut</th><th class="right">Actions</th></tr></thead>
                <tbody>
                    @forelse ($categories as $categorie)
                        <tr>
                            <td data-label="Nom"><span class="title">{{ $categorie->nom }}</span></td>
                            <td data-label="Description" style="color:var(--muted)">{{ $categorie->description ?? '-' }}</td>
                            <td data-label="Signalements">{{ $categorie->signalements_count }}</td>
                            <td data-label="Statut">
                                @if ($categorie->actif)<span class="sc-badge sc-badge--actif">Active</span>@else<span class="sc-badge sc-badge--inactif">Inactive</span>@endif
                            </td>
                            <td data-label="Actions" class="right">
                                <div class="row-actions">
                                    <a href="{{ route('admin.categories.edit', $categorie) }}" class="sc-btn sc-btn--ghost sc-btn--sm"><x-icon name="pencil" :size="15" /> Modifier</a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $categorie) }}" onsubmit="return confirm('Supprimer cette catégorie ?');">
                                        @csrf @method('DELETE')
                                        <button class="sc-btn sc-btn--danger-soft sc-btn--sm" aria-label="Supprimer {{ $categorie->nom }}"><x-icon name="trash" :size="15" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><span class="empty__ico"><x-icon name="tag" :size="28" /></span><h3>Aucune catégorie</h3><p>Créez la première pour que les citoyens puissent classer leurs signalements.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="table-foot"><span></span>{{ $categories->links() }}</div>
        </section>
    </div>
</x-app-layout>
