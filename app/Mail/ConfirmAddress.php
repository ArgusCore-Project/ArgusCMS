<?php

namespace App\Mail;

use App\Support\Settings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The link a new player opens to show the e-mail address is theirs; the account is made when they do. */
class ConfirmAddress extends Mailable
{
    public function __construct(public string $name, public string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Confirm your e-mail address for :site', ['site' => Settings::get('site.name')]));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.confirm', text: 'mail.confirm-text', with: ['site' => Settings::get('site.name')]);
    }
}
