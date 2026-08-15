<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Support;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * The resolved invite configuration for one context — either the "default"
 * context built from the config file, or a per-panel context built by
 * UserInvitesPlugin. Everything the invite/accept flow needs to know
 * (user model, guard, expiry, fields, delivery, redirect) lives here.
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

    /**
     * @param  array<string, mixed>  $config
     */
    public static function fromConfig(array $config, string $name = 'default'): self
    {
        return new self(
            name: $name,
            userModel: $config['user_model'] ?? 'App\\Models\\User',
            guard: $config['guard'] ?? null,
            expiryHours: (int) ($config['expiry_hours'] ?? 24),
            redirect: $config['redirect'] ?? '/',
            delivery: DeliveryMode::from($config['delivery'] ?? 'auto'),
            notification: $config['notification'] ?? \VmeRetail\UserInvites\Notifications\UserInvitationNotification::class,
            layout: $config['layout'] ?? 'user-invites::layouts.accept',
            inviteFields: FieldDefinition::collect($config['invite_fields'] ?? []),
            acceptFields: FieldDefinition::collect($config['accept_fields'] ?? []),
        );
    }

    public function newUserModel(): Model
    {
        return new $this->userModel;
    }
}
