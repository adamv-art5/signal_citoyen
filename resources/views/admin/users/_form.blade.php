@php $user = $user ?? null; @endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($user)
        @method('PUT')
    @endif

    <div>
        <x-input-label for="name" value="Nom" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                      :value="old('name', $user?->name)" required autofocus />
        <x-input-error class="mt-2" :messages="$errors->get('name')" />
    </div>

    <div>
        <x-input-label for="email" value="Email" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full"
                      :value="old('email', $user?->email)" required />
        <x-input-error class="mt-2" :messages="$errors->get('email')" />
    </div>

    <div>
        <x-input-label for="telephone" value="Téléphone (optionnel)" />
        <x-text-input id="telephone" name="telephone" type="text" class="mt-1 block w-full"
                      :value="old('telephone', $user?->telephone)" />
        <x-input-error class="mt-2" :messages="$errors->get('telephone')" />
    </div>

    <div>
        <x-input-label for="role" value="Rôle" />
        <select id="role" name="role" required
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            @foreach ($roles as $role)
                <option value="{{ $role }}"
                    @selected(old('role', $user?->roles->first()?->name ?? 'citoyen') === $role)>
                    {{ ucfirst($role) }}
                </option>
            @endforeach
        </select>
        <x-input-error class="mt-2" :messages="$errors->get('role')" />
    </div>

    <div>
        <x-input-label for="password"
                       :value="$user ? 'Nouveau mot de passe (laisser vide pour ne pas changer)' : 'Mot de passe'" />
        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full"
                      autocomplete="new-password" :required="! $user" />
        <x-input-error class="mt-2" :messages="$errors->get('password')" />
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>Enregistrer</x-primary-button>
        <a href="{{ route('admin.users.index') }}"
           class="text-sm text-gray-500 hover:underline">Annuler</a>
    </div>
</form>