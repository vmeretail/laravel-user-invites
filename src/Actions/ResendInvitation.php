<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Actions;

use Illuminate\Database\Eloquent\Model;
use VmeRetail\UserInvites\Data\IssuedInvitation;
use VmeRetail\UserInvites\Exceptions\InvalidInvitationException;
use VmeRetail\UserInvites\Models\UserInvitation;
use VmeRetail\UserInvites\Support\ContextRegistry;
use VmeRetail\UserInvites\Support\DeliveryMode;
use VmeRetail\UserInvites\Support\DeliveryModeResolver;

/**
 * Rotates a pending (or expired) invitation's token and delivers it again.
 * The previous accept link stops working.
 */
final readonly class ResendInvitation
{
    public function __construct(
        private ContextRegistry $contexts,
        private IssueUserInvitation $issueUserInvitation,
        private DeliveryModeResolver $deliveryModeResolver,
    ) {}

    public function execute(
        Model $user,
        ?string $context = null,
        ?DeliveryMode $forceDelivery = null,
    ): IssuedInvitation {
        $existing = UserInvitation::query()
            ->where('user_id', $user->getKey())
            ->first();

        if ($existing?->isAccepted()) {
            throw new InvalidInvitationException('This invitation has already been accepted.');
        }

        $resolvedContext = $this->contexts->get(
            $context ?? $existing?->context ?? 'default',
        );

        $issued = $this->issueUserInvitation->execute(
            $user,
            $resolvedContext,
            $existing?->invite_attributes ?? [],
            $existing?->invited_by_id,
        );

        $delivery = $forceDelivery ?? $this->deliveryModeResolver->resolve($resolvedContext);

        if ($delivery === DeliveryMode::Mail) {
            $user->notify(new ($resolvedContext->notification)(
                acceptUrl: $issued->acceptUrl,
                expiresAt: $issued->invitation->expires_at,
            ));

            return $issued->withMailed(true);
        }

        return $issued;
    }
}
