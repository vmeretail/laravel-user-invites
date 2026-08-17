<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Filament\Actions;

use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use VmeRetail\UserInvites\Actions\ResendInvitation;
use VmeRetail\UserInvites\Filament\Support\InviteFeedback;
use VmeRetail\UserInvites\Support\DeliveryMode;

/**
 * Table row action that produces a fresh accept link for manual sharing,
 * regardless of the configured delivery mode. Because only the token's hash
 * is stored, generating a link necessarily rotates the token — any
 * previously shared link stops working.
 *
 *     ->recordActions([CopyInviteLinkAction::make()])
 */
final class CopyInviteLinkAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'copyInviteLink';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('Copy invite link'))
            ->icon('heroicon-o-link')
            ->requiresConfirmation()
            ->modalHeading(__('Generate invite link'))
            ->modalDescription(__('This generates a fresh invitation link. Any previously shared link will stop working.'))
            ->visible(fn (Model $record): bool => $record->invitation !== null && ! $record->invitation->isAccepted())
            ->action(function (Model $record, Component $livewire): void {
                $issued = app(ResendInvitation::class)->execute(
                    $record,
                    forceDelivery: DeliveryMode::Link,
                );

                InviteFeedback::link(
                    $livewire,
                    $issued->acceptUrl,
                    __('This is a fresh invitation link — any previously shared link has stopped working.'),
                );
            });
    }
}
