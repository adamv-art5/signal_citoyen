<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\PieceJointe;
use App\Models\Signalement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SignalementController extends Controller
{
    public function show($id)
    {
        $signalement = Signalement::with(['categorie', 'piecesJointes'])->findOrFail($id);

        return view('signalements.show', compact('signalement'));
    }

    public function index()
    {
        $signalements = \App\Models\Signalement::where('user_id', auth()->id())->latest()->paginate(10);

        return view('signalements.index', compact('signalements'));
    }

    public function publications()
    {
        $signalements = Signalement::with(['categorie', 'user'])
            ->withCount('commentaires')
            ->latest()
            ->paginate(10);

        return view('signalements.publications', compact('signalements'));
    }

    public function create()
    {
        $categories = $this->categoriesPourFormulaire();

        return view('signalements.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $signalement = Signalement::create([
            'user_id'      => $request->user()->id,
            'categorie_id' => $data['categorie_id'],
            'titre'        => $data['titre'],
            'description'  => $data['description'],
            'adresse'      => $data['adresse'],
            'latitude'     => $data['latitude'] ?? null,
            'longitude'    => $data['longitude'] ?? null,
            'photo_path'   => $request->hasFile('photo')
                ? $request->file('photo')->store('signalements', 'public')
                : null,
            'statut'       => 'en_attente',
        ]);

        $this->enregistrerPiecesJointes($request, $signalement);

        activity()
            ->causedBy($request->user())
            ->performedOn($signalement)
            ->log('a créé le signalement ' . $signalement->titre);

        return redirect()->route('signalements.show', $signalement)
            ->with('status', 'Signalement créé.');
    }

    public function edit(Signalement $signalement)
    {
        Gate::authorize('update', $signalement);

        $signalement->load('piecesJointes');
        $categories = $this->categoriesPourFormulaire($signalement);

        return view('signalements.edit', compact('signalement', 'categories'));
    }

    public function update(Request $request, Signalement $signalement)
    {
        Gate::authorize('update', $signalement);

        $data = $request->validate($this->rules($signalement));

        $photoPath = $signalement->photo_path;

        if ($request->hasFile('photo')) {
            $this->supprimerFichier($photoPath);
            $photoPath = $request->file('photo')->store('signalements', 'public');
        } elseif ($request->boolean('supprimer_photo')) {
            $this->supprimerFichier($photoPath);
            $photoPath = null;
        }

        $signalement->update([
            'categorie_id' => $data['categorie_id'],
            'titre'        => $data['titre'],
            'description'  => $data['description'],
            'adresse'      => $data['adresse'],
            'latitude'     => $data['latitude'] ?? null,
            'longitude'    => $data['longitude'] ?? null,
            'photo_path'   => $photoPath,
        ]);

        if (!empty($data['supprimer_pieces'])) {
            $signalement->piecesJointes()
                ->whereIn('id', $data['supprimer_pieces'])
                ->get()
                ->each(function (PieceJointe $piece) {
                    $this->supprimerFichier($piece->fichier_path);
                    $piece->delete();
                });
        }

        $this->enregistrerPiecesJointes($request, $signalement);

        activity()
            ->causedBy($request->user())
            ->performedOn($signalement)
            ->log('a modifié le signalement ' . $signalement->titre);

        return redirect()->route('signalements.show', $signalement)
            ->with('status', 'Signalement mis à jour.');
    }

    public function destroy(Request $request, Signalement $signalement)
    {
        Gate::authorize('delete', $signalement);

        $signalement->piecesJointes->each(fn (PieceJointe $piece) => $this->supprimerFichier($piece->fichier_path));
        $this->supprimerFichier($signalement->photo_path);

        $titre = $signalement->titre;
        $signalement->delete();

        activity()
            ->causedBy($request->user())
            ->log('a supprimé le signalement ' . $titre);

        $route = $request->user()->hasRole('admin') ? 'admin.signalements' : 'signalements.index';

        return redirect()->route($route)->with('status', 'Signalement supprimé.');
    }

    private function rules(?Signalement $signalement = null): array
    {
        $categorieActuelle = $signalement?->categorie_id;

        return [
            'titre'        => ['required', 'string', 'max:255'],
            'description'  => ['required', 'string', 'max:5000'],
            'categorie_id' => ['required', Rule::exists('categories', 'id')->where(
                fn ($query) => $query->where('actif', true)->orWhere('id', $categorieActuelle)
            )],
            'adresse'      => ['required', 'string', 'max:255'],
            'latitude'     => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude'    => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'photo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'pieces_jointes'   => ['nullable', 'array', 'max:5'],
            'pieces_jointes.*' => ['image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'supprimer_pieces'   => ['nullable', 'array'],
            'supprimer_pieces.*' => ['integer'],
        ];
    }

    private function categoriesPourFormulaire(?Signalement $signalement = null)
    {
        return Categorie::where(fn ($query) => $query
                ->where('actif', true)
                ->orWhere('id', $signalement?->categorie_id))
            ->orderBy('nom')
            ->get();
    }

    private function enregistrerPiecesJointes(Request $request, Signalement $signalement): void
    {
        foreach ($request->file('pieces_jointes', []) as $fichier) {
            PieceJointe::create([
                'signalement_id' => $signalement->id,
                'type'           => 'image',
                'fichier_path'   => $fichier->store('signalements/pieces', 'public'),
            ]);
        }
    }

    private function supprimerFichier(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
