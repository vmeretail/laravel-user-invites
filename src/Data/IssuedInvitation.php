<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Data;

use VmeRetail\UserInvites\Models\UserInvitation;

/**
 * Result of issuing (or re-issuing) an invitation. The plaintext token and
 * accept URL only exist here — the database stores the token's hash.
 */
final readonly class IssuedInvitation
{
    public function __construct(
        public UserInvitation $invitation,
        public string $plaintextToken,
        public string $acceptUrl,
        public bool $wasMailed = false,
    ) {}

    public function withMailed(bool $wasMailed): self
    {
        return new self($this->invitation, $this->plaintextToken, $this->acceptUrl, $wasMailed);
    }
}
