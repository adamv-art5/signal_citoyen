<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** E-mail contenant le code à 6 chiffres. */
class PasswordResetCode extends Mailable
{
    public function __construct(
        public string $code,
        public string $nom,
        public int $minutes = 10,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre code de vérification : ' . $this->code);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.password-code');
    }
}
