<?php

namespace App\Http\Controllers;
use App\Notifications\GeneralNotification;
use App\Models\Signalement;
use Illuminate\Http\Request;
use App\Models\HistoriqueStatut;
use App\Mail\SignalementStatutChange;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminController extends Controller
{
        public function dashboard()
    {
        $total = Signalement::count();
        $enAttente = Signalement::where('statut', 'en_attente')->count();
        $enCours = Signalement::where('statut', 'en_cours')->count();
        $resolus = Signalement::where('statut', 'resolu')->count();
        $rejetes = Signalement::where('statut', 'rejete')->count();

     
        $statsCategories = \App\Models\Categorie::withCount('signalements')->get();
        
        $labels = $statsCategories->pluck('nom');
        $data = $statsCategories->pluck('signalements_count');

        $signalementsCarte = Signalement::with(['user:id,name,email,telephone', 'categorie:id,nom'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest()
            ->get();

        $pins = $signalementsCarte->map(fn (Signalement $s) => [
            'id'          => $s->id,
            'titre'       => $s->titre,
            'description' => Str::limit($s->description, 400),
            'statut'      => $s->statut,
            'adresse'     => $s->adresse,
            'lat'         => (float) $s->latitude,
            'lng'         => (float) $s->longitude,
            'date'        => $s->created_at?->format('d/m/Y à H:i'),
            'categorie'   => $s->categorie->nom ?? null,
            'photo'       => $s->photo_path ? Storage::disk('public')->url($s->photo_path) : null,
            'citoyen'     => [
                'nom'       => $s->user->name ?? 'Utilisateur supprimé',
                'email'     => $s->user->email ?? null,
                'telephone' => $s->user->telephone ?? null,
                'url'       => $s->user ? route('admin.users.show', $s->user->id) : null,
            ],
            'url'         => route('admin.show', $s->id),
        ])->values();

        $sansLocalisation = $total - $pins->count();

        return view('admin.dashboard', compact(
            'total', 'enAttente', 'enCours', 'resolus', 'rejetes', 
            'labels', 'data', 'pins', 'sansLocalisation'
        ));
    }
        public function index()
    {
        $signalements = Signalement::with('categorie')->latest()->paginate(10);
        return view('admin.signalements.index', compact('signalements'));
    }
        public function show($id)
    {
        $signalement = Signalement::with(['categorie', 'historique'])->findOrFail($id);
        return view('admin.signalements.show', compact('signalement'));
    }

          public function updateStatut(Request $request, $id)
    {
        $signalement = Signalement::findOrFail($id);
        $ancienStatut = $signalement->statut;
        $nouveauStatut = $request->statut;

        if (!$signalement->peutTransitionnerVers($nouveauStatut)) {
            return redirect()->back()->with('error', 'Action impossible : transition de statut non autorisée.');
        }

       
        $signalement->update(['statut' => $nouveauStatut]);
        
        HistoriqueStatut::create([
            'signalement_id' => $signalement->id,
            'user_id' => auth()->id(),
            'ancien_statut' => $ancienStatut,
            'nouveau_statut' => $nouveauStatut,
            'commentaire' => 'Changement de statut par l\'administrateur.'
        ]);

        $signalement->user->notify(new GeneralNotification(
            'Votre signalement #' . $signalement->id . ' a changé de statut. Nouveau statut : ' . $nouveauStatut,
            '/signalements/' . $signalement->id
        ));

        try {
            Mail::to($signalement->user)->send(
                new SignalementStatutChange($signalement, $ancienStatut, $nouveauStatut)
            );
        } catch (\Throwable $e) {
            \Log::error("Email de changement de statut NON envoyé (signalement #{$signalement->id}, destinataire {$signalement->user->email}) : " . $e->getMessage());
            report($e);

            return redirect()->back()->with('success', "Le statut a été mis à jour, mais l'email au citoyen n'a pas pu être envoyé (vérifiez la configuration MAIL_* du fichier .env).");
        }

        return redirect()->back()->with('success', 'Le statut a été mis à jour ! Un email a été envoyé au citoyen.');
    }
    }
