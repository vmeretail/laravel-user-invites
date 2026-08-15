<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Data;

/**
 * Input for InviteUser: the invitee's email plus any invite-time field values
 * (e.g. is_admin, name) captured from the configured invite fields.
 */
final readonly class PendingInvite
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public string $email,
        public array $attributes = [],
        public string $context = 'default',
        public int|string|null $invitedById = null,
    ) {}
}
