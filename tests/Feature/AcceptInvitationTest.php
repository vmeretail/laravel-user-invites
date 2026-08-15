<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Tests\Feature;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use VmeRetail\UserInvites\Actions\AcceptInvitation;
use VmeRetail\UserInvites\Actions\InviteUser;
use VmeRetail\UserInvites\Data\AcceptInvitationData;
use VmeRetail\UserInvites\Data\IssuedInvitation;
use VmeRetail\UserInvites\Data\PendingInvite;
use VmeRetail\UserInvites\Exceptions\ExpiredInvitationException;
use VmeRetail\UserInvites\Exceptions\InvalidInvitationException;
use VmeRetail\UserInvites\Support\ContextRegistry;
use VmeRetail\UserInvites\Support\InviteContext;
use VmeRetail\UserInvites\Tests\TestCase;

final class AcceptInvitationTest extends TestCase
{
    public function test_it_activates_the_user_and_marks_the_invitation_accepted(): void
    {
        $issued = $this->invite('accept@example.com');

        $user = app(AcceptInvitation::class)->execute(
            $issued->invitation,
            new AcceptInvitationData(password: 'super-secret-password'),
        );

        $this->assertTrue(Hash::check('super-secret-password', $user->password));
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($issued->invitation->refresh()->isAccepted());
    }

    public function test_accept_time_column_fields_are_written_to_the_user(): void
    {
        config()->set('user-invites.accept_fields', [
            'name' => ['rules' => ['required', 'string', 'max:255']],
        ]);

        $issued = $this->invite('named@example.com');

        $user = app(AcceptInvitation::class)->execute(
            $issued->invitation,
            new AcceptInvitationData(password: 'super-secret-password', fields: ['name' => 'Ada Lovelace']),
        );

        $this->assertSame('Ada Lovelace', $user->name);
    }

    public function test_non_column_values_are_handed_to_the_apply_attributes_hook(): void
    {
        config()->set('user-invites.invite_fields', [
            'team' => ['rules' => ['required', 'string']],
        ]);
        config()->set('user-invites.accept_fields', [
            'role' => ['type' => 'select', 'rules' => ['required'], 'options' => ['a' => 'A']],
        ]);

        $received = null;
        $this->registerHookContext(function ($user, array $extras) use (&$received): void {
            $received = $extras;
        });

        $issued = $this->invite('hooked@example.com', ['team' => 'platform']);

        app(AcceptInvitation::class)->execute(
            $issued->invitation,
            new AcceptInvitationData(password: 'super-secret-password', fields: ['role' => 'a']),
        );

        $this->assertSame(['team' => 'platform', 'role' => 'a'], $received);
    }

    public function test_expired_invitations_throw(): void
    {
        $issued = $this->invite('late@example.com');
        $this->travel(25)->hours();

        $this->expectException(ExpiredInvitationException::class);

        app(AcceptInvitation::class)->execute(
            $issued->invitation,
            new AcceptInvitationData(password: 'super-secret-password'),
        );
    }

    public function test_already_accepted_invitations_throw(): void
    {
        $issued = $this->invite('twice@example.com');

        app(AcceptInvitation::class)->execute(
            $issued->invitation,
            new AcceptInvitationData(password: 'super-secret-password'),
        );

        $this->expectException(InvalidInvitationException::class);

        app(AcceptInvitation::class)->execute(
            $issued->invitation->refresh(),
            new AcceptInvitationData(password: 'another-password'),
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function invite(string $email, array $attributes = []): IssuedInvitation
    {
        Notification::fake();

        return app(InviteUser::class)->execute(new PendingInvite(email: $email, attributes: $attributes));
    }

    private function registerHookContext(callable $hook): void
    {
        $registry = app(ContextRegistry::class);
        $default = $registry->get('default');

        $registry->put(new InviteContext(
            name: 'default',
            userModel: $default->userModel,
            guard: $default->guard,
            expiryHours: $default->expiryHours,
            redirect: $default->redirect,
            delivery: $default->delivery,
            notification: $default->notification,
            layout: $default->layout,
            inviteFields: $default->inviteFields,
            acceptFields: $default->acceptFields,
            applyAttributesUsing: $hook(...),
        ));
    }
}
