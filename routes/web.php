<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmeRetail\UserInvites\Livewire\AcceptInvitationPage;

Route::livewire(
    config('user-invites.route.path', '/user-invites/accept/{invitation}'),
    AcceptInvitationPage::class,
)
    ->name('user-invites.accept')
    ->middleware(config('user-invites.route.middleware', ['web', 'signed', 'throttle:10,1']));
