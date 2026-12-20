{{-- COMMENTAIRES d'un signalement. Variable : $signalement --}}
<section class="panel" style="margin-top:20px">
    <div class="panel__head"><h2><x-icon name="users" /> Commentaires</h2></div>
    <div class="panel__body">
        <form method="POST" action="{{ route('commentaires.store', $signalement) }}" style="display:grid;gap:10px">
            @csrf
            <label class="sc-label" for="message">Votre commentaire</label>
            <textarea id="message" name="message" rows="3" required class="sc-textarea" placeholder="Écrire un commentaire…">{{ old('message') }}</textarea>
            <x-input-error :messages="$errors->get('message')" />
            <div><x-primary-button>Commenter</x-primary-button></div>
        </form>

        <div style="margin-top:20px;display:grid;gap:12px">
            @forelse ($signalement->commentaires()->with('user')->latest()->get() as $c)
                <div style="background:var(--sand-50);border:1px solid var(--line);border-radius:14px;padding:12px 16px">
                    <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px;color:var(--muted)">
                        <span><strong style="color:var(--brand-950)">{{ $c->user->name }}</strong> · {{ $c->created_at->diffForHumans() }}</span>
                        @if ($c->user_id === auth()->id())
                            <form method="POST" action="{{ route('commentaires.destroy', $c) }}">
                                @csrf @method('DELETE')
                                <button class="link-btn" style="color:#a1272f">Supprimer</button>
                            </form>
                        @endif
                    </div>
                    <p style="margin-top:6px;white-space:pre-line">{{ $c->message }}</p>
                </div>
            @empty
                <p style="color:var(--muted)">Aucun commentaire pour le moment.</p>
            @endforelse
        </div>
    </div>
</section>
