<?php

namespace App\Http\Controllers;

use App\Models\Commentaire;
use App\Models\Signalement;
use App\Notifications\GeneralNotification;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Signalement $signalement)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $commentaire = Commentaire::create([
            'signalement_id' => $signalement->id,
            'user_id'        => $request->user()->id,
            'message'        => $data['message'],
        ]);

        if ($signalement->user_id !== $request->user()->id) {
            $signalement->user->notify(new GeneralNotification(
                $request->user()->name . ' a commenté votre signalement',
                url('/signalements/' . $signalement->id)
            ));
        }

        return back()->with('status', 'Commentaire ajouté.');
    }

    public function destroy(Request $request, Commentaire $commentaire)
    {
        abort_unless($commentaire->user_id === $request->user()->id, 403);

        $commentaire->delete();

        return back()->with('status', 'Commentaire supprimé.');
    }
}