<x-app-layout>
    <x-slot name="header">
        <h2>Mon profil</h2>
    </x-slot>

    {{-- La section « Mettre à jour le mot de passe » a été retirée.
         (Le mot de passe se change maintenant via « Mot de passe oublié ».) --}}
    <div class="page-wrap" style="max-width:860px;display:grid;gap:20px">
        <div class="panel">
            <div class="panel__body" style="max-width:640px">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="panel">
            <div class="panel__body" style="max-width:640px">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
