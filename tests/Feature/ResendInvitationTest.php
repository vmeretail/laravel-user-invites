<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Tests\Feature;

use Illuminate\Support\Facades\Notification;
use VmeRetail\UserInvites\Actions\InviteUser;
use VmeRetail\UserInvites\Actions\ResendInvitation;
use VmeRetail\UserInvites\Data\PendingInvite;
use VmeRetail\UserInvites\Exceptions\InvalidInvitationException;
use VmeRetail\UserInvites\Notifications\UserInvitationNotification;
use VmeRetail\UserInvites\Support\DeliveryMode;
use VmeRetail\UserInvites\Support\FieldDefinition;
use VmeRetail\UserInvites\Tests\TestCase;

final class ResendInvitationTest extends TestCase
{
    public function test_it_rotates_the_token_and_extends_expiry(): void
    {
        Notification::fake();

        $issued = app(InviteUser::class)->execute(new PendingInvite(email: 'resend@example.com'));
        $originalToken = $issued->invitation->token;
        $user = $issued->invitation->user;

        $this->travel(2)->hours();

        $reissued = app(ResendInvitation::class)->execute($user);

        $this->assertSame($issued->invitation->id, $reissued->invitation->id);
        $this->assertNotSame($originalToken, $reissued->invitation->token);
        $this->assertTrue($reissued->invitation->expires_at->isAfter(now()->addHours(23)));
    }

    public function test_it_can_resend_an_expired_invitation(): void
    {
        Notification::fake();

        $issued = app(InviteUser::class)->execute(new PendingInvite(email: 'expired@example.com'));
        $user = $issued->invitation->user;

        $this->travel(25)->hours();
        $this->assertTrue($issued->invitation->refresh()->isExpired());

        $reissued = app(ResendInvitation::class)->execute($user);

        $this->assertTrue($reissued->invitation->isPending());
    }

    public function test_it_refuses_accepted_invitations(): void
    {
        Notification::fake();

        $issued = app(InviteUser::class)->execute(new PendingInvite(email: 'done@example.com'));
        $issued->invitation->update(['accepted_at' => now()]);

        $this->expectException(InvalidInvitationException::class);

        app(ResendInvitation::class)->execute($issued->invitation->user);
    }

    public function test_forced_link_delivery_skips_mail_even_with_a_real_mailer(): void
    {
        Notification::fake();
        config()->set('mail.default', 'smtp');

        $issued = app(InviteUser::class)->execute(new PendingInvite(email: 'copy@example.com'));
        Notification::fake();

        $reissued = app(ResendInvitation::class)->execute(
            $issued->invitation->user,
            forceDelivery: DeliveryMode::Link,
        );

        $this->assertFalse($reissued->wasMailed);
        Notification::assertNothingSent();
    }

    public function test_resending_preserves_invite_attributes(): void
    {
        Notification::fake();
        $this->defaultContext(fn ($context) => $context->inviteFields = FieldDefinition::collect([
            'team' => ['rules' => ['required', 'string']],
        ]));

        $issued = app(InviteUser::class)->execute(new PendingInvite(
            email: 'attrs@example.com',
            attributes: ['team' => 'design'],
        ));

        $reissued = app(ResendInvitation::class)->execute($issued->invitation->user);

        $this->assertSame(['team' => 'design'], $reissued->invitation->invite_attributes);
    }

    public function test_mail_mode_resends_the_notification(): void
    {
        Notification::fake();
        config()->set('mail.default', 'smtp');

        $issued = app(InviteUser::class)->execute(new PendingInvite(email: 'again@example.com'));
        $user = $issued->invitation->user;

        $reissued = app(ResendInvitation::class)->execute($user);

        $this->assertTrue($reissued->wasMailed);
        Notification::assertSentToTimes($user, UserInvitationNotification::class, 2);
    }
}
