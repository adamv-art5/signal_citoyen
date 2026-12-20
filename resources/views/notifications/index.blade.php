{{-- NOTIFICATIONS. Variable : $notifications (paginée) --}}
<x-app-layout>
    <x-slot name="header"><h2>Notifications</h2></x-slot>

    <div class="page-wrap" style="margin-top:18px;max-width:860px">
        <div class="page-head">
            <p style="margin:0">Les changements de statut de vos signalements.</p>
            @if(auth()->user()->unreadNotifications->isNotEmpty())
                <form method="POST" action="{{ route('notifications.readAll') }}">
                    @csrf
                    <button class="sc-btn sc-btn--soft sc-btn--sm"><x-icon name="check-circle" :size="16" /> Tout marquer comme lu</button>
                </form>
            @endif
        </div>

        <section class="panel">
            @forelse ($notifications as $n)
                <div class="notif {{ $n->read_at ? 'is-read' : '' }}">
                    <span class="notif__dot" aria-hidden="true"></span>
                    <div>
                        <div class="notif__msg">{{ $n->data['message'] }}</div>
                        <div class="notif__time">{{ $n->created_at->diffForHumans() }}@unless($n->read_at) · non lue @endunless</div>
                    </div>
                    @unless($n->read_at)
                        <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                            @csrf
                            <button class="sc-btn sc-btn--ghost sc-btn--sm">Marquer comme lu</button>
                        </form>
                    @endunless
                </div>
            @empty
                <div class="empty"><span class="empty__ico"><x-icon name="bell" :size="28" /></span><h3>Aucune notification</h3><p>Vous serez prévenu à chaque changement de statut.</p></div>
            @endforelse
            <div class="table-foot"><span></span>{{ $notifications->links() }}</div>
        </section>
    </div>
</x-app-layout>
