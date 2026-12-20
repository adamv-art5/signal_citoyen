@php $categorie = $categorie ?? null; @endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($categorie)
        @method('PUT')
    @endif

    <div>
        <x-input-label for="nom" value="Nom" />
        <x-text-input id="nom" name="nom" type="text" class="mt-1 block w-full"
                      :value="old('nom', $categorie?->nom)" required autofocus />
        <x-input-error class="mt-2" :messages="$errors->get('nom')" />
    </div>

    <div>
        <x-input-label for="description" value="Description" />
        <textarea id="description" name="description" rows="3"
                  class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ old('description', $categorie?->description) }}</textarea>
        <x-input-error class="mt-2" :messages="$errors->get('description')" />
    </div>

    <div class="flex items-center gap-2">
        <input type="hidden" name="actif" value="0">
        <input id="actif" name="actif" type="checkbox" value="1"
               @checked(old('actif', $categorie?->actif ?? true))>
        <x-input-label for="actif" value="Catégorie active" />
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>Enregistrer</x-primary-button>
        <a href="{{ route('admin.categories.index') }}"
           class="text-sm text-gray-500 hover:underline">Annuler</a>
    </div>
</form>