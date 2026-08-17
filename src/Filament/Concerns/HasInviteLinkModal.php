<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;

/**
 * Add this trait to the Filament page hosting the invite actions (usually
 * the users list page). When an invitation must be shared manually, the
 * actions open this modal — the invitation link with a copy button that
 * confirms the copy — instead of a toast notification.
 *
 *     class ListUsers extends ListRecords
 *     {
 *         use HasInviteLinkModal;
 *     }
 */
trait HasInviteLinkModal
{
    public function showInviteLinkAction(): Action
    {
        return Action::make('showInviteLink')
            ->modalHeading(__('Share the invitation link'))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('Done'))
            ->modalWidth(Width::Large)
            ->modalContent(fn (array $arguments): View => view('user-invites::filament.invite-link-modal', [
                'url' => $arguments['url'] ?? '',
                'message' => $arguments['message'] ?? null,
            ]));
    }
}
