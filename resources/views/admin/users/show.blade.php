{{-- FICHE UTILISATEUR (admin). Variable : $user --}}
<x-app-layout>
    <x-slot name="header"><h2>{{ $user->name }}</h2></x-slot>

    <div class="page-wrap" style="margin-top:18px;max-width:900px">
        @if (session('status'))<div class="alert alert--ok" role="status"><x-icon name="check-circle" /> {{ session('status') }}</div>@endif
        @if ($errors->has('user'))<div class="alert alert--err" role="alert"><x-icon name="alert" /> {{ $errors->first('user') }}</div>@endif

        <div class="page-head">
            <div></div>
            <a href="{{ route('admin.users.index') }}" class="sc-btn sc-btn--ghost"><x-icon name="arrow-left" :size="18" /> Retour à la liste</a>
        </div>

        <div class="stack-gap">
            <section class="panel">
                <div class="panel__body">
                    <div class="profile-head">
                        @if ($user->photo)
                            <span class="avatar"><img src="{{ asset('storage/'.$user->photo) }}" alt="Photo de {{ $user->name }}"></span>
                        @else
                            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        @endif
                        <div>
                            <h1 class="detail-title" style="font-size:24px">{{ $user->name }}</h1>
                            <div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap">
                                @foreach ($user->roles as $role)<span class="sc-badge sc-badge--role">{{ $role->name }}</span>@endforeach
                                @if ($user->is_banned)<span class="sc-badge sc-badge--banni">Banni</span>@else<span class="sc-badge sc-badge--actif">Actif</span>@endif
                            </div>
                        </div>
                    </div>

                    <div class="meta-grid">
                        <div class="meta"><span class="meta__ico"><x-icon name="mail" :size="18" /></span><div><small>E-mail</small><span>{{ $user->email }}</span></div></div>
                        <div class="meta"><span class="meta__ico"><x-icon name="user" :size="18" /></span><div><small>Téléphone</small><span>{{ $user->telephone ?? '-' }}</span></div></div>
                        <div class="meta"><span class="meta__ico"><x-icon name="calendar" :size="18" /></span><div><small>Inscrit le</small><span>{{ $user->created_at->format('d/m/Y H:i') }}</span></div></div>
                        <div class="meta"><span class="meta__ico"><x-icon name="clipboard-list" :size="18" /></span><div><small>Signalements · Commentaires</small><span>{{ $user->signalements_count }} · {{ $user->commentaires_count }}</span></div></div>
                    </div>

                    <div style="margin-top:24px">
                        <a href="{{ route('admin.users.edit', $user) }}" class="sc-btn sc-btn--primary"><x-icon name="pencil" :size="18" /> Modifier</a>
                    </div>
                </div>
            </section>

            @if ($user->id !== auth()->id())
                <section class="panel {{ $user->is_banned ? '' : 'danger-zone' }}">
                    @if ($user->is_banned)
                        <div class="panel__head"><h2><x-icon name="shield-check" /> Utilisateur banni</h2></div>
                        <div class="panel__body">
                            <p style="color:var(--muted)">Raison : {{ $user->ban_reason ?? '-' }}<br>
                                Jusqu'au : {{ $user->banned_until ? $user->banned_until->format('d/m/Y H:i') : 'Indéfiniment' }}</p>
                            <form method="POST" action="{{ route('admin.users.unban', $user) }}" style="margin-top:16px">
                                @csrf @method('PATCH')
                                <button class="sc-btn sc-btn--primary"><x-icon name="check-circle" :size="18" /> Débannir</button>
                            </form>
                        </div>
                    @else
                        <div class="panel__head"><h2 style="color:#912a30"><x-icon name="alert" /> Bannir cet utilisateur</h2></div>
                        <div class="panel__body">
                            <form method="POST" action="{{ route('admin.users.ban', $user) }}" style="display:grid;gap:16px;max-width:520px">
                                @csrf @method('PATCH')
                                <div>
                                    <label class="sc-label" for="ban_reason">Raison (optionnel)</label>
                                    <textarea id="ban_reason" name="ban_reason" rows="2" class="sc-textarea">{{ old('ban_reason') }}</textarea>
                                    <x-input-error :messages="$errors->get('ban_reason')" />
                                </div>
                                <div>
                                    <label class="sc-label" for="banned_until">Jusqu'au (vide = indéfiniment)</label>
                                    <input id="banned_until" name="banned_until" type="datetime-local" value="{{ old('banned_until') }}" class="sc-input" style="max-width:280px">
                                    <x-input-error :messages="$errors->get('banned_until')" />
                                </div>
                                <div><button class="sc-btn sc-btn--danger"><x-icon name="alert" :size="18" /> Bannir</button></div>
                            </form>
                        </div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
