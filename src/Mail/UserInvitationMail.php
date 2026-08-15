<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Mail;

use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class UserInvitationMail extends Mailable
{
    public function __construct(
        public string $acceptUrl,
        public CarbonInterface $expiresAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __("You're invited to :app", ['app' => config('app.name')]),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'user-invites::mail.invitation');
    }
}
