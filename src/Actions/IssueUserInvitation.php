<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use VmeRetail\UserInvites\Contracts\InvitationUrlGenerator;
use VmeRetail\UserInvites\Data\IssuedInvitation;
use VmeRetail\UserInvites\Models\UserInvitation;
use VmeRetail\UserInvites\Support\InviteContext;

/**
 * Creates or rotates the invitation record for a user. Re-issuing overwrites
 * the token and expiry and resets acceptance, so any previously shared link
 * stops working.
 */
final readonly class IssueUserInvitation
{
    public function __construct(private InvitationUrlGenerator $urlGenerator) {}

    /**
     * @param  array<string, mixed>  $extraAttributes
     */
    public function execute(
        Model $user,
        InviteContext $context,
        array $extraAttributes = [],
        int|string|null $invitedById = null,
    ): IssuedInvitation {
        $plaintextToken = Str::random(60);

        $invitation = UserInvitation::query()->updateOrCreate(
            ['user_id' => $user->getKey()],
            [
                'token' => UserInvitation::hashToken($plaintextToken),
                'context' => $context->name,
                'invite_attributes' => $extraAttributes !== [] ? $extraAttributes : null,
                'expires_at' => now()->addHours($context->expiryHours),
                'accepted_at' => null,
                'invited_by_id' => $invitedById,
            ],
        );

        $acceptUrl = $this->urlGenerator->generate(
            $invitation,
            $plaintextToken,
            $invitation->expires_at,
        );

        return new IssuedInvitation(
            invitation: $invitation,
            plaintextToken: $plaintextToken,
            acceptUrl: $acceptUrl,
        );
    }
}
