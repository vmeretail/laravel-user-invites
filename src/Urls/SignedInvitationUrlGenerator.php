<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Urls;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\URL;
use VmeRetail\UserInvites\Contracts\InvitationUrlGenerator;
use VmeRetail\UserInvites\Models\UserInvitation;

/**
 * Default generator: a Laravel temporary signed route whose signature expires
 * together with the invitation itself.
 */
final class SignedInvitationUrlGenerator implements InvitationUrlGenerator
{
    public function generate(
        UserInvitation $invitation,
        string $plaintextToken,
        CarbonInterface $expiresAt,
    ): string {
        return URL::temporarySignedRoute('user-invites.accept', $expiresAt, [
            'invitation' => $plaintextToken,
        ]);
    }
}
