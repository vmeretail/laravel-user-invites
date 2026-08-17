<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Filament\Actions;

use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use VmeRetail\UserInvites\Actions\ResendInvitation;
use VmeRetail\UserInvites\Filament\Support\InviteFeedback;

/**
 * Table row action that rotates a pending invitation's token and delivers it
 * again. Visible while the record's invitation is unaccepted.
 *
 *     ->recordActions([ResendInvitationAction::make()])
 */
final class ResendInvitationAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'resendInvitation';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('Resend invitation'))
            ->icon('heroicon-o-envelope')
            ->visible(fn (Model $record): bool => $record->invitation !== null && ! $record->invitation->isAccepted())
            ->action(function (Model $record, Component $livewire): void {
                $issued = app(ResendInvitation::class)->execute($record);

                InviteFeedback::send($livewire, $issued);
            });
    }
}
