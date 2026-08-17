<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Tests\Feature;

use VmeRetail\UserInvites\Support\DeliveryMode;
use VmeRetail\UserInvites\Support\DeliveryModeResolver;
use VmeRetail\UserInvites\Support\InviteContext;
use VmeRetail\UserInvites\Tests\TestCase;

final class DeliveryModeResolverTest extends TestCase
{
    public function test_auto_falls_back_to_link_for_fake_or_missing_mailers(): void
    {
        foreach (['log', 'array', 'null', null, ''] as $mailer) {
            config()->set('mail.default', $mailer);

            $this->assertSame(
                DeliveryMode::Link,
                $this->resolve(),
                sprintf('Mailer [%s] should resolve to link mode.', var_export($mailer, true)),
            );
        }
    }

    public function test_auto_uses_mail_for_real_mailers(): void
    {
        foreach (['smtp', 'ses', 'postmark', 'resend', 'sendmail'] as $mailer) {
            config()->set('mail.default', $mailer);

            $this->assertSame(DeliveryMode::Mail, $this->resolve());
        }
    }

    public function test_explicit_delivery_mode_wins_over_detection(): void
    {
        config()->set('mail.default', 'smtp');
        $this->assertSame(DeliveryMode::Link, $this->resolve(DeliveryMode::Link));

        config()->set('mail.default', 'log');
        $this->assertSame(DeliveryMode::Mail, $this->resolve(DeliveryMode::Mail));
    }

    private function resolve(?DeliveryMode $delivery = null): DeliveryMode
    {
        $context = InviteContext::default();

        if ($delivery !== null) {
            $context->delivery = $delivery;
        }

        return (new DeliveryModeResolver)->resolve($context);
    }
}
