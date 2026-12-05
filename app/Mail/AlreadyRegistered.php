<?php

namespace App\Mail;

use App\Support\Settings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Somebody tried to create an account with an address that has one. The website answers them exactly as it answers
 * a new address ("we sent a link"), so nobody learns from the form who plays here; the address's owner gets this.
 */
class AlreadyRegistered extends Mailable
{
    public function __construct(public string $signIn, public string $forgot) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('You already have an account at :site', ['site' => Settings::get('site.name')]));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.already', text: 'mail.already-text', with: ['site' => Settings::get('site.name')]);
    }
}
