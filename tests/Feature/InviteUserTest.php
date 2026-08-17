<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Tests\Feature;

use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use VmeRetail\UserInvites\Actions\InviteUser;
use VmeRetail\UserInvites\Data\PendingInvite;
use VmeRetail\UserInvites\Models\UserInvitation;
use VmeRetail\UserInvites\Notifications\UserInvitationNotification;
use VmeRetail\UserInvites\Support\FieldDefinition;
use VmeRetail\UserInvites\Tests\Fixtures\User;
use VmeRetail\UserInvites\Tests\TestCase;

final class InviteUserTest extends TestCase
{
    public function test_it_creates_an_unverified_passwordless_user_with_an_invitation(): void
    {
        Notification::fake();

        $issued = app(InviteUser::class)->execute(new PendingInvite(email: 'invitee@example.com'));

        $user = User::query()->where('email', 'invitee@example.com')->firstOrFail();
        $this->assertNull($user->password);
        $this->assertNull($user->email_verified_at);

        $invitation = $issued->invitation;
        $this->assertSame($user->id, $invitation->user_id);
        $this->assertSame('default', $invitation->context);
        $this->assertTrue($invitation->isPending());
        $this->assertSame(UserInvitation::hashToken($issued->plaintextToken), $invitation->token);
        $this->assertNotEmpty($issued->acceptUrl);
    }

    public function test_invitation_expires_after_the_configured_hours(): void
    {
        Notification::fake();
        $this->defaultContext(fn ($context) => $context->expiryHours = 48);

        $issued = app(InviteUser::class)->execute(new PendingInvite(email: 'expiry@example.com'));

        $this->assertTrue($issued->invitation->expires_at->between(
            now()->addHours(47),
            now()->addHours(49),
        ));
    }

    public function test_mail_mode_sends_the_notification(): void
    {
        Notification::fake();
        config()->set('mail.default', 'smtp');

        $issued = app(InviteUser::class)->execute(new PendingInvite(email: 'mailed@example.com'));

        $this->assertTrue($issued->wasMailed);
        Notification::assertSentTo(
            $issued->invitation->user,
            UserInvitationNotification::class,
            fn (UserInvitationNotification $notification): bool => $notification->acceptUrl === $issued->acceptUrl,
        );
    }

    public function test_link_mode_does_not_send_but_returns_the_accept_url(): void
    {
        Notification::fake();
        config()->set('mail.default', 'log');

        $issued = app(InviteUser::class)->execute(new PendingInvite(email: 'manual@example.com'));

        $this->assertFalse($issued->wasMailed);
        $this->assertStringContainsString('signature=', $issued->acceptUrl);
        Notification::assertNothingSent();
    }

    public function test_invite_field_values_split_between_user_columns_and_invitation_attributes(): void
    {
        Notification::fake();
        $this->defaultContext(fn ($context) => $context->inviteFields = FieldDefinition::collect([
            'is_admin' => ['type' => 'checkbox', 'rules' => ['boolean']],
            'team' => ['rules' => ['required', 'string']],
        ]));

        $issued = app(InviteUser::class)->execute(new PendingInvite(
            email: 'admin@example.com',
            attributes: ['is_admin' => true, 'team' => 'engineering'],
        ));

        $user = $issued->invitation->user;
        $this->assertTrue($user->is_admin);
        $this->assertSame(['team' => 'engineering'], $issued->invitation->invite_attributes);
    }

    public function test_invite_field_values_are_validated(): void
    {
        Notification::fake();
        $this->defaultContext(fn ($context) => $context->inviteFields = FieldDefinition::collect([
            'team' => ['rules' => ['required', 'string']],
        ]));

        $this->expectException(ValidationException::class);

        app(InviteUser::class)->execute(new PendingInvite(email: 'invalid@example.com'));
    }
}
