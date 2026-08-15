<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Filament\Tables;

use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * Preconfigured badge column showing whether a user is still invited or
 * active. Eager-load the relation on the table for best performance:
 *
 *     ->modifyQueryUsing(fn ($query) => $query->with('invitation'))
 *     ->columns([InvitationStatusColumn::make(), ...])
 */
final class InvitationStatusColumn extends TextColumn
{
    public static function getDefaultName(): ?string
    {
        return 'invitation_status';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('Status'))
            ->badge()
            ->state(fn (Model $record): string => match (true) {
                $record->invitation?->isPending() => __('Invited'),
                $record->invitation !== null && $record->invitation->isExpired() && ! $record->invitation->isAccepted() => __('Expired'),
                default => __('Active'),
            })
            ->color(fn (string $state): string => match ($state) {
                __('Invited') => 'warning',
                __('Expired') => 'danger',
                default => 'success',
            });
    }
}
