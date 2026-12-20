<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Modifier « {{ $categorie->nom }} »
        </h2>
    </x-slot>

    <div class="py-8 max-w-2xl mx-auto sm:px-6 lg:px-8">
        <div class="p-6 bg-white dark:bg-gray-800 rounded">
            @include('admin.categories._form', [
                'action'    => route('admin.categories.update', $categorie),
                'categorie' => $categorie,
            ])
        </div>
    </div>
</x-app-layout>