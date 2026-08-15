<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use VmeRetail\UserInvites\Support\ContextRegistry;
use VmeRetail\UserInvites\Support\DeliveryMode;
use VmeRetail\UserInvites\Support\FieldDefinition;
use VmeRetail\UserInvites\Support\InviteContext;

/**
 * Registers a per-panel invite context in one line:
 *
 *     ->plugin(UserInvitesPlugin::make())
 *
 * Each panel gets its own independent context (named after the panel id by
 * default), starting from the user-invites config file defaults and refined
 * via the fluent methods below — so two panels can run separate invite
 * systems with different fields, expiry, guards, and redirects.
 */
final class UserInvitesPlugin implements Plugin
{
    private ?string $context = null;

    private ?string $userModel = null;

    private ?string $guard = null;

    private ?int $expiryHours = null;

    private Closure|string|null $redirect = null;

    private ?string $delivery = null;

    private ?string $notification = null;

    private ?string $layout = null;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $inviteFields = null;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $acceptFields = null;

    private ?Closure $applyAttributesUsing = null;

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'user-invites';
    }

    public function context(string $name): static
    {
        $this->context = $name;

        return $this;
    }

    /** @param  class-string  $model */
    public function userModel(string $model): static
    {
        $this->userModel = $model;

        return $this;
    }

    public function guard(string $guard): static
    {
        $this->guard = $guard;

        return $this;
    }

    public function expiresAfterHours(int $hours): static
    {
        $this->expiryHours = $hours;

        return $this;
    }

    /** @param  (Closure(\Illuminate\Database\Eloquent\Model): (string|null))|string  $redirect */
    public function redirect(Closure|string $redirect): static
    {
        $this->redirect = $redirect;

        return $this;
    }

    public function delivery(string|DeliveryMode $delivery): static
    {
        $this->delivery = $delivery instanceof DeliveryMode ? $delivery->value : $delivery;

        return $this;
    }

    /** @param  class-string  $notification */
    public function notification(string $notification): static
    {
        $this->notification = $notification;

        return $this;
    }

    public function layout(string $layout): static
    {
        $this->layout = $layout;

        return $this;
    }

    /** @param  array<string, array<string, mixed>>  $fields */
    public function inviteFields(array $fields): static
    {
        $this->inviteFields = $fields;

        return $this;
    }

    /** @param  array<string, array<string, mixed>>  $fields */
    public function acceptFields(array $fields): static
    {
        $this->acceptFields = $fields;

        return $this;
    }

    /** @param  Closure(\Illuminate\Database\Eloquent\Model, array<string, mixed>): void  $callback */
    public function applyAttributesUsing(Closure $callback): static
    {
        $this->applyAttributesUsing = $callback;

        return $this;
    }

    public function register(Panel $panel): void
    {
        $defaults = config('user-invites', []);
        $panelId = $panel->getId();

        $context = new InviteContext(
            name: $this->context ?? $panelId,
            userModel: $this->userModel ?? $defaults['user_model'] ?? 'App\\Models\\User',
            guard: $this->guard ?? $panel->getAuthGuard(),
            expiryHours: $this->expiryHours ?? (int) ($defaults['expiry_hours'] ?? 24),
            redirect: $this->redirect
                ?? fn (): string => Filament::getPanel($panelId)->getUrl(),
            delivery: DeliveryMode::from($this->delivery ?? $defaults['delivery'] ?? 'auto'),
            notification: $this->notification
                ?? $defaults['notification']
                ?? Notifications\UserInvitationNotification::class,
            layout: $this->layout ?? $defaults['layout'] ?? 'user-invites::layouts.accept',
            inviteFields: FieldDefinition::collect($this->inviteFields ?? $defaults['invite_fields'] ?? []),
            acceptFields: FieldDefinition::collect($this->acceptFields ?? $defaults['accept_fields'] ?? []),
            applyAttributesUsing: $this->applyAttributesUsing,
            panelId: $panelId,
        );

        app(ContextRegistry::class)->put($context);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
