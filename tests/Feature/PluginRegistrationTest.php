<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Tests\Feature;

use Filament\Contracts\Plugin;
use Filament\Panel;
use VmeRetail\UserInvites\Support\ContextRegistry;
use VmeRetail\UserInvites\Support\DeliveryMode;
use VmeRetail\UserInvites\Tests\Fixtures\User;
use VmeRetail\UserInvites\Tests\TestCase;
use VmeRetail\UserInvites\UserInvitesPlugin;

final class PluginRegistrationTest extends TestCase
{
    public function test_it_is_a_filament_plugin(): void
    {
        $plugin = UserInvitesPlugin::make();

        $this->assertInstanceOf(Plugin::class, $plugin);
        $this->assertSame('user-invites', $plugin->getId());
    }

    public function test_registering_on_a_panel_creates_a_context_named_after_the_panel(): void
    {
        $panel = Panel::make()->id('admin');

        UserInvitesPlugin::make()->register($panel);

        $registry = app(ContextRegistry::class);
        $this->assertTrue($registry->has('admin'));

        $context = $registry->get('admin');
        $this->assertSame('admin', $context->panelId);
        $this->assertSame(24, $context->expiryHours);
    }

    public function test_fluent_overrides_shape_the_context(): void
    {
        $panel = Panel::make()->id('app');

        UserInvitesPlugin::make()
            ->context('tenant')
            ->userModel(User::class)
            ->guard('tenant-guard')
            ->expiresAfterHours(168)
            ->delivery('link')
            ->inviteFields(['is_admin' => ['type' => 'checkbox', 'rules' => ['boolean']]])
            ->acceptFields(['name' => ['rules' => ['required']]])
            ->register($panel);

        $context = app(ContextRegistry::class)->get('tenant');

        $this->assertSame(User::class, $context->userModel);
        $this->assertSame('tenant-guard', $context->guard);
        $this->assertSame(168, $context->expiryHours);
        $this->assertSame(DeliveryMode::Link, $context->delivery);
        $this->assertArrayHasKey('is_admin', $context->inviteFields);
        $this->assertArrayHasKey('name', $context->acceptFields);
        $this->assertSame('app', $context->panelId);
    }

    public function test_two_panels_register_independent_contexts(): void
    {
        UserInvitesPlugin::make()->expiresAfterHours(24)->register(Panel::make()->id('one'));
        UserInvitesPlugin::make()->expiresAfterHours(72)->register(Panel::make()->id('two'));

        $registry = app(ContextRegistry::class);

        $this->assertSame(24, $registry->get('one')->expiryHours);
        $this->assertSame(72, $registry->get('two')->expiryHours);
    }
}
