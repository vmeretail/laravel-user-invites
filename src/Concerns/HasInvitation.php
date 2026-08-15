<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Concerns;

use Illuminate\Database\Eloquent\Relations\HasOne;
use VmeRetail\UserInvites\Models\UserInvitation;

/**
 * Adds the invitation relation to the host application's user model.
 */
trait HasInvitation
{
    /** @return HasOne<UserInvitation, $this> */
    public function invitation(): HasOne
    {
        return $this->hasOne(UserInvitation::class, 'user_id');
    }
}
