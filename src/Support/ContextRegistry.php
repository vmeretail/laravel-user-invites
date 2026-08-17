<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Support;

/**
 * Container singleton holding every registered InviteContext, keyed by name.
 * Filament panels register a context each via UserInvitesPlugin; headless
 * (non-Filament) usage falls back to a context built from the package
 * defaults, customisable by putting your own context in from a provider.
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
        return $this->contexts[$name] ??= InviteContext::default($name);
    }

    public function has(string $name): bool
    {
        return isset($this->contexts[$name]);
    }
}
