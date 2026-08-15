<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Support;

/**
 * Container singleton holding every registered InviteContext, keyed by name.
 * Filament panels register a context each via UserInvitesPlugin; headless
 * (non-Filament) usage falls back to the "default" context, which is built
 * lazily from the user-invites config file.
 */
final class ContextRegistry
{
    /** @var array<string, InviteContext> */
    private array $contexts = [];

    public function put(InviteContext $context): void
    {
        $this->contexts[$context->name] = $context;
    }

    public function get(string $name = 'default'): InviteContext
    {
        return $this->contexts[$name]
            ??= InviteContext::fromConfig(config('user-invites', []), $name);
    }

    public function has(string $name): bool
    {
        return isset($this->contexts[$name]);
    }
}
