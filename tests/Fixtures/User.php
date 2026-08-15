<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use VmeRetail\UserInvites\Concerns\HasInvitation;

final class User extends Authenticatable
{
    use HasInvitation;
    use Notifiable;

    protected $table = 'users';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }
}
