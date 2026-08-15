<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Contracts;

use Carbon\CarbonInterface;
use VmeRetail\UserInvites\Models\UserInvitation;

/**
 * Builds the public accept URL for an invitation. Rebind this in a host
 * service provider to customise URL generation — e.g. multi-tenant apps
 * that sign URLs on a tenant domain.
 */
interface InvitationUrlGenerator
{
    public function generate(
        UserInvitation $invitation,
        string $plaintextToken,
        CarbonInterface $expiresAt,
    ): string;
}
