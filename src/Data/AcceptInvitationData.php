<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Data;

/**
 * Input for AcceptInvitation: the chosen password plus any accept-time field
 * values (e.g. name, role) captured on the public accept page.
 */
final readonly class AcceptInvitationData
{
    /**
     * @param  array<string, mixed>  $fields
     */
    public function __construct(
        public string $password,
        public array $fields = [],
    ) {}
}
