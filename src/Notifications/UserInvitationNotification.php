<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Notifications;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use VmeRetail\UserInvites\Mail\UserInvitationMail;

/**
 * Delivers the invitation email. The accept URL is generated before the
 * notification is queued, so queued sends never need request context and
 * custom URL generators are honoured automatically.
 */
class UserInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $acceptUrl,
        public readonly CarbonInterface $expiresAt,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        if (blank($notifiable->email ?? null)) {
            return [];
        }

        return ['mail'];
    }

    public function toMail(object $notifiable): UserInvitationMail
    {
        return (new UserInvitationMail(
            acceptUrl: $this->acceptUrl,
            expiresAt: $this->expiresAt,
        ))->to($notifiable->email);
    }
}
