<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categorie;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategorieController extends Controller
{
    public function index()
    {
        $categories = Categorie::withCount('signalements')
            ->orderBy('nom')
            ->paginate(15);

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nom'         => ['required', 'string', 'max:255', 'unique:categories,nom'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['slug'] = Str::slug($data['nom']);
        $data['actif'] = $request->boolean('actif');

        $categorie = Categorie::create($data);

        activity()
            ->causedBy($request->user())
            ->performedOn($categorie)
            ->log('a créé la catégorie ' . $categorie->nom);

        return redirect()->route('admin.categories.index')
            ->with('status', 'Catégorie créée.');
    }

    public function edit(Categorie $categorie)
    {
        return view('admin.categories.edit', compact('categorie'));
    }

    public function update(Request $request, Categorie $categorie)
    {
        $data = $request->validate([
            'nom'         => ['required', 'string', 'max:255', Rule::unique('categories', 'nom')->ignore($categorie->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['slug'] = Str::slug($data['nom']);
        $data['actif'] = $request->boolean('actif');

        $ancienNom = $categorie->nom;
        $categorie->update($data);

        activity()
            ->causedBy($request->user())
            ->performedOn($categorie)
            ->log('a modifié la catégorie ' . $ancienNom);

        return redirect()->route('admin.categories.index')
            ->with('status', 'Catégorie modifiée.');
    }

    public function destroy(Request $request, Categorie $categorie)
    {
        if ($categorie->signalements()->exists()) {
            return back()->withErrors([
                'categorie' => 'Impossible de supprimer « ' . $categorie->nom . ' » : elle contient des signalements.',
            ]);
        }

        $nom = $categorie->nom;
        $categorie->delete();

        activity()
            ->causedBy($request->user())
            ->log('a supprimé la catégorie ' . $nom);

        return redirect()->route('admin.categories.index')
            ->with('status', 'Catégorie supprimée.');
    }
}