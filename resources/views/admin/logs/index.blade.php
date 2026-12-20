{{-- JOURNAL D'ACTIVITÉ (admin). Variable : $logs (paginée) --}}
<x-app-layout>
    <x-slot name="header"><h2>Journal d'activité</h2></x-slot>

    <div class="page-wrap" style="margin-top:18px;max-width:1000px">
        <div class="page-head"><p style="margin:0">Qui a fait quoi, et quand.</p></div>
        <section class="panel">
            <table class="dt">
                <thead><tr><th>Qui</th><th>Action</th><th>Quand</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td data-label="Qui">
                                <div class="user-cell">
                                    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($log->causer?->name ?? 'S', 0, 1)) }}</span>
                                    <span class="title">{{ $log->causer?->name ?? 'Système' }}</span>
                                </div>
                            </td>
                            <td data-label="Action">{{ $log->description }}</td>
                            <td data-label="Quand">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="empty"><span class="empty__ico"><x-icon name="activity" :size="28" /></span><h3>Aucune activité</h3><p>Les actions des utilisateurs seront listées ici.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="table-foot"><span></span>{{ $logs->links() }}</div>
        </section>
    </div>
</x-app-layout>
