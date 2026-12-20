<?php

namespace App\Mail;

use App\Models\Signalement;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SignalementStatutChange extends Mailable
{
    use SerializesModels;

    public const LIBELLES = [
        'en_attente' => 'En attente',
        'en_cours'   => 'En cours',
        'resolu'     => 'Résolu',
        'rejete'     => 'Rejeté',
    ];

    public function __construct(
        public Signalement $signalement,
        public string $ancienStatut,
        public string $nouveauStatut,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre signalement #' . $this->signalement->id . ' a changé de statut',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.signalement-statut-change',
            with: [
                'ancienLibelle'  => self::LIBELLES[$this->ancienStatut] ?? $this->ancienStatut,
                'nouveauLibelle' => self::LIBELLES[$this->nouveauStatut] ?? $this->nouveauStatut,
                'url'            => route('signalements.show', $this->signalement),
            ],
        );
    }
}
