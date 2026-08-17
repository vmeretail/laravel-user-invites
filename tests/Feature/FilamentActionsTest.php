<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Tests\Feature;

use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use VmeRetail\UserInvites\Filament\Actions\CopyInviteLinkAction;
use VmeRetail\UserInvites\Filament\Concerns\HasInviteLinkModal;
use VmeRetail\UserInvites\Filament\Actions\InviteUserAction;
use VmeRetail\UserInvites\Filament\Actions\ResendInvitationAction;
use VmeRetail\UserInvites\Filament\Tables\InvitationStatusColumn;
use VmeRetail\UserInvites\Tests\TestCase;

final class FilamentActionsTest extends TestCase
{
    public function test_actions_instantiate_with_their_default_names(): void
    {
        $this->assertInstanceOf(Action::class, $invite = InviteUserAction::make());
        $this->assertSame('inviteUser', $invite->getName());

        $this->assertInstanceOf(Action::class, $resend = ResendInvitationAction::make());
        $this->assertSame('resendInvitation', $resend->getName());

        $this->assertInstanceOf(Action::class, $copy = CopyInviteLinkAction::make());
        $this->assertSame('copyInviteLink', $copy->getName());
    }

    public function test_status_column_reports_invitation_state(): void
    {
        $column = InvitationStatusColumn::make();

        $this->assertInstanceOf(TextColumn::class, $column);
        $this->assertSame('invitation_status', $column->getName());
    }

    public function test_invite_link_modal_trait_defines_the_modal_action(): void
    {
        $host = new class
        {
            use HasInviteLinkModal;
        };

        $action = $host->showInviteLinkAction();

        $this->assertInstanceOf(Action::class, $action);
        $this->assertSame('showInviteLink', $action->getName());
    }
}
