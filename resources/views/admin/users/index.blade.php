{{-- UTILISATEURS (admin). Variables : $users (paginée), $q (recherche) --}}
<x-app-layout>
    <x-slot name="header"><h2>Utilisateurs</h2></x-slot>

    <div class="page-wrap" style="margin-top:18px">
        @if (session('status'))<div class="alert alert--ok" role="status"><x-icon name="check-circle" /> {{ session('status') }}</div>@endif
        @if ($errors->has('user'))<div class="alert alert--err" role="alert"><x-icon name="alert" /> {{ $errors->first('user') }}</div>@endif

        <div class="page-head">
            <p style="margin:0">Gérez les comptes, les rôles et les bannissements.</p>
            <a href="{{ route('admin.users.create') }}" class="sc-btn sc-btn--primary"><x-icon name="plus" :size="18" /> Nouvel utilisateur</a>
        </div>

        <section class="panel">
            <form method="GET" action="{{ route('admin.users.index') }}" class="toolbar">
                <label class="search" style="max-width:420px">
                    <span class="sr-only">Rechercher par nom ou e-mail</span>
                    <x-icon name="search" :size="18" />
                    <input type="search" name="q" value="{{ $q }}" class="sc-input" placeholder="Rechercher par nom ou e-mail…">
                </label>
                <button class="sc-btn sc-btn--primary sc-btn--sm">Chercher</button>
            </form>

            <table class="dt">
                <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Inscrit le</th><th class="right">Actions</th></tr></thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td data-label="Nom">
                                <div class="user-cell">
                                    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                    <span class="title">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td data-label="E-mail">{{ $user->email }}</td>
                            <td data-label="Rôle">
                                @forelse ($user->roles as $role)<span class="sc-badge sc-badge--role">{{ $role->name }}</span>@empty<span class="hint">-</span>@endforelse
                            </td>
                            <td data-label="Statut">
                                @if ($user->is_banned)<span class="sc-badge sc-badge--banni">Banni</span>@else<span class="sc-badge sc-badge--actif">Actif</span>@endif
                            </td>
                            <td data-label="Inscrit le">{{ $user->created_at->format('d/m/Y') }}</td>
                            <td data-label="Actions" class="right">
                                <div class="row-actions">
                                    <a href="{{ route('admin.users.show', $user) }}" class="sc-btn sc-btn--soft sc-btn--sm">Voir</a>
                                    <a href="{{ route('admin.users.edit', $user) }}" class="sc-btn sc-btn--ghost sc-btn--sm"><x-icon name="pencil" :size="15" /> Modifier</a>
                                    @if ($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Supprimer cet utilisateur ?');">
                                            @csrf @method('DELETE')
                                            <button class="sc-btn sc-btn--danger-soft sc-btn--sm" aria-label="Supprimer {{ $user->name }}"><x-icon name="trash" :size="15" /></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty"><span class="empty__ico"><x-icon name="users" :size="28" /></span><h3>Aucun utilisateur</h3><p>Aucun résultat pour cette recherche.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="table-foot"><span></span>{{ $users->links() }}</div>
        </section>
    </div>
</x-app-layout>
