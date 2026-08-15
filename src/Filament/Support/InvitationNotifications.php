<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Filament\Support;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Js;
use VmeRetail\UserInvites\Data\IssuedInvitation;

/**
 * Shared Filament feedback for the invite actions: a plain success toast when
 * the invitation was emailed, or a persistent notification carrying the
 * accept URL with copy-to-clipboard when it must be shared manually.
 */
final class InvitationNotifications
{
    public static function send(IssuedInvitation $issued): void
    {
        if ($issued->wasMailed) {
            Notification::make()
                ->title(__('Invitation sent'))
                ->success()
                ->send();

            return;
        }

        self::sendLink($issued->acceptUrl);
    }

    public static function sendLink(string $acceptUrl): void
    {
        Notification::make()
            ->title(__('Invitation link created'))
            ->body(__('Mail is not configured to send automatically — copy this link and share it with the invited user.'))
            ->persistent()
            ->success()
            ->actions([
                Action::make('copyInviteLink')
                    ->label(__('Copy invite link'))
                    ->alpineClickHandler(
                        'window.navigator.clipboard.writeText(' . Js::from($acceptUrl) . ')',
                    ),
            ])
            ->send();
    }
}
