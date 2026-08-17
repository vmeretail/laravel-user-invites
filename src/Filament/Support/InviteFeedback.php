<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Filament\Support;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Js;
use Livewire\Component;
use VmeRetail\UserInvites\Data\IssuedInvitation;

/**
 * Shared Filament feedback for the invite actions. A mailed invitation gets
 * a plain success toast. A manually shared one opens the invite-link modal
 * (copy button with confirmation) when the hosting page uses the
 * HasInviteLinkModal trait, falling back to a persistent notification with
 * a copy action otherwise.
 */
final class InviteFeedback
{
    public static function send(Component $livewire, IssuedInvitation $issued): void
    {
        if ($issued->wasMailed) {
            Notification::make()
                ->title(__('Invitation sent'))
                ->success()
                ->send();

            return;
        }

        self::link(
            $livewire,
            $issued->acceptUrl,
            __('Mail is not configured to send automatically — copy this link and share it with the invited user.'),
        );
    }

    public static function link(Component $livewire, string $acceptUrl, ?string $message = null): void
    {
        if (method_exists($livewire, 'showInviteLinkAction') && method_exists($livewire, 'replaceMountedAction')) {
            $livewire->replaceMountedAction('showInviteLink', [
                'url' => $acceptUrl,
                'message' => $message,
            ]);

            return;
        }

        Notification::make()
            ->title(__('Invitation link created'))
            ->body($message ?? __('Copy this link and share it with the invited user.'))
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
