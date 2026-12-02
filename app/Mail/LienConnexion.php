<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LienConnexion extends Mailable
{
    public function __construct(public string $url, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre lien de connexion — Notes pas disgracieuses');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.lien-connexion', text: 'mail.lien-connexion-texte');
    }
}
