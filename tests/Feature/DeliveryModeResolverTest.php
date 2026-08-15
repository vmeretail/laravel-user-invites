<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Tests\Feature;

use VmeRetail\UserInvites\Support\ContextRegistry;
use VmeRetail\UserInvites\Support\DeliveryMode;
use VmeRetail\UserInvites\Support\DeliveryModeResolver;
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
        config()->set('user-invites.delivery', 'link');
        $this->assertSame(DeliveryMode::Link, $this->resolve('link-forced'));

        config()->set('mail.default', 'log');
        config()->set('user-invites.delivery', 'mail');
        $this->assertSame(DeliveryMode::Mail, $this->resolve('mail-forced'));
    }

    private function resolve(string $contextName = 'default'): DeliveryMode
    {
        $context = app(ContextRegistry::class)->get($contextName);

        return (new DeliveryModeResolver)->resolve($context);
    }
}
