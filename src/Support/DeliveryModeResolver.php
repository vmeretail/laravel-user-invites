<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Support;

/**
 * Decides whether an invitation is emailed or surfaced as a copyable link.
 * "auto" treats log/array/null mailers (and a missing default) as "no real
 * mail driver configured" and falls back to link mode.
 */
final class DeliveryModeResolver
{
    private const array FAKE_MAILERS = ['log', 'array', 'null'];

    public function resolve(InviteContext $context): DeliveryMode
    {
        if ($context->delivery !== DeliveryMode::Auto) {
            return $context->delivery;
        }

        $mailer = config('mail.default');

        if (! is_string($mailer) || $mailer === '' || in_array($mailer, self::FAKE_MAILERS, true)) {
            return DeliveryMode::Link;
        }

        return DeliveryMode::Mail;
    }
}
