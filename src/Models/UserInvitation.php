<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use VmeRetail\UserInvites\Support\ContextRegistry;

/**
 * The 1:1 invitation record for an invited user. Only the sha256 hash of the
 * token is stored; the plaintext token lives solely in the accept URL and is
 * resolved back to this model via route-model binding.
 */
final class UserInvitation extends Model
{
    protected $fillable = [
        'user_id',
        'token',
        'context',
        'invite_attributes',
        'expires_at',
        'accepted_at',
        'invited_by_id',
    ];

    public static function hashToken(string $plaintextToken): string
    {
        return hash('sha256', $plaintextToken);
    }

    public static function findByToken(string $plaintextToken): ?self
    {
        return self::query()
            ->where('token', self::hashToken($plaintextToken))
            ->first();
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        return self::findByToken((string) $value);
    }

    /** @return BelongsTo<Model, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(
            app(ContextRegistry::class)->get($this->context ?? 'default')->userModel,
        );
    }

    /** @return BelongsTo<Model, $this> */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(
            app(ContextRegistry::class)->get($this->context ?? 'default')->userModel,
            'invited_by_id',
        );
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function isPending(): bool
    {
        return ! $this->isAccepted() && ! $this->isExpired();
    }

    protected function casts(): array
    {
        return [
            'invite_attributes' => 'array',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }
}
