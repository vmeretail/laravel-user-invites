<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Support;

use Closure;
use Illuminate\Database\Eloquent\Model;
use VmeRetail\UserInvites\Notifications\UserInvitationNotification;

/**
 * The resolved invite configuration for one context — either the built-in
 * "default" context, or a per-panel context built by UserInvitesPlugin.
 * Everything the invite/accept flow needs to know (user model, guard,
 * expiry, fields, delivery, redirect) lives here.
 *
 * There is no config file: defaults are defined here and overridden per
 * panel via the plugin's fluent API, or headlessly by putting a customised
 * context into the ContextRegistry from a service provider.
 */
final class InviteContext
{
    /**
     * @param  class-string<Model>  $userModel
     * @param  array<string, FieldDefinition>  $inviteFields
     * @param  array<string, FieldDefinition>  $acceptFields
     * @param  (Closure(Model): (string|null))|string  $redirect
     * @param  class-string  $notification
     * @param  (Closure(Model, array<string, mixed>): void)|null  $applyAttributesUsing
     */
    public function __construct(
        public string $name,
        public string $userModel,
        public ?string $guard,
        public int $expiryHours,
        public Closure|string $redirect,
        public DeliveryMode $delivery,
        public string $notification,
        public string $layout,
        public array $inviteFields = [],
        public array $acceptFields = [],
        public ?Closure $applyAttributesUsing = null,
        public ?string $panelId = null,
    ) {}

    public static function default(string $name = 'default'): self
    {
        return new self(
            name: $name,
            userModel: 'App\\Models\\User',
            guard: null,
            expiryHours: 24,
            redirect: '/',
            delivery: DeliveryMode::Auto,
            notification: UserInvitationNotification::class,
            layout: 'user-invites::layouts.accept',
        );
    }

    public function newUserModel(): Model
    {
        return new $this->userModel;
    }
}
