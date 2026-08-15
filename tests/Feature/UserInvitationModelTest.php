<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Tests\Feature;

use VmeRetail\UserInvites\Models\UserInvitation;
use VmeRetail\UserInvites\Tests\Fixtures\User;
use VmeRetail\UserInvites\Tests\TestCase;

final class UserInvitationModelTest extends TestCase
{
    public function test_it_finds_an_invitation_by_plaintext_token(): void
    {
        $invitation = $this->createInvitation('plain-token');

        $found = UserInvitation::findByToken('plain-token');

        $this->assertNotNull($found);
        $this->assertTrue($found->is($invitation));
        $this->assertNull(UserInvitation::findByToken('wrong-token'));
    }

    public function test_route_binding_resolves_the_plaintext_token(): void
    {
        $invitation = $this->createInvitation('route-token');

        $resolved = (new UserInvitation)->resolveRouteBinding('route-token');

        $this->assertTrue($resolved->is($invitation));
        $this->assertNull((new UserInvitation)->resolveRouteBinding('missing'));
    }

    public function test_status_helpers(): void
    {
        $pending = $this->createInvitation('pending');
        $this->assertTrue($pending->isPending());
        $this->assertFalse($pending->isExpired());
        $this->assertFalse($pending->isAccepted());

        $expired = $this->createInvitation('expired', expiresAt: now()->subHour());
        $this->assertTrue($expired->isExpired());
        $this->assertFalse($expired->isPending());

        $accepted = $this->createInvitation('accepted', acceptedAt: now());
        $this->assertTrue($accepted->isAccepted());
        $this->assertFalse($accepted->isPending());
    }

    public function test_user_relation_resolves_the_context_user_model(): void
    {
        $invitation = $this->createInvitation('with-user');

        $this->assertInstanceOf(User::class, $invitation->user);
    }

    private function createInvitation(
        string $token,
        $expiresAt = null,
        $acceptedAt = null,
    ): UserInvitation {
        $user = User::query()->create(['email' => $token . '@example.com']);

        return UserInvitation::query()->create([
            'user_id' => $user->id,
            'token' => UserInvitation::hashToken($token),
            'expires_at' => $expiresAt ?? now()->addDay(),
            'accepted_at' => $acceptedAt,
        ]);
    }
}
