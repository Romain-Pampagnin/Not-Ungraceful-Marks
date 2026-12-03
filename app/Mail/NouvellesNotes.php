<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NouvellesNotes extends Mailable
{
    /** @param  list<string>  $notes */
    public function __construct(public array $notes, public string $url) {}

    public function envelope(): Envelope
    {
        $sujet = count($this->notes) === 1
            ? 'Nouvelle note publiée : '.$this->notes[0]
            : count($this->notes).' nouvelles notes publiées';

        return new Envelope(subject: $sujet);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.nouvelles-notes', text: 'mail.nouvelles-notes-texte');
    }
}
