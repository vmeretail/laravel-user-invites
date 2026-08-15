<?php

declare(strict_types=1);

use VmeRetail\UserInvites\Notifications\UserInvitationNotification;

return [

    /*
    |--------------------------------------------------------------------------
    | Default invite context
    |--------------------------------------------------------------------------
    |
    | These values form the "default" context, used whenever an invitation is
    | issued outside a Filament panel (or by a panel that does not override
    | them). Each panel that registers UserInvitesPlugin gets its own context
    | starting from these defaults.
    |
    */

    // The user model invited users are created as.
    'user_model' => env('USER_INVITES_USER_MODEL', 'App\\Models\\User'),

    // Auth guard used to log the user in after accepting. null = default guard.
    'guard' => null,

    // Hours until an invitation (and its signed link) expires.
    'expiry_hours' => 24,

    // Where to send the user after accepting. A path/URL, or override per
    // panel with a closure via UserInvitesPlugin::redirect().
    'redirect' => '/',

    // 'auto' sends mail when a real mailer is configured and falls back to a
    // copyable link otherwise. 'mail' and 'link' force either behaviour.
    'delivery' => 'auto',

    // Notification class used to deliver the invitation. Must accept the
    // same constructor arguments as the default implementation.
    'notification' => UserInvitationNotification::class,

    // Blade layout the public accept page renders into.
    'layout' => 'user-invites::layouts.accept',

    'route' => [
        'path' => '/user-invites/accept/{invitation}',
        'middleware' => ['web', 'signed', 'throttle:10,1'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fields
    |--------------------------------------------------------------------------
    |
    | Extra fields captured when the invite is created (invite_fields) and on
    | the public accept page (accept_fields). Values whose key matches a users
    | table column are written to the user; anything else is stored on the
    | invitation and handed to the applyAttributesUsing() hook on accept.
    |
    | 'is_admin' => [
    |     'label' => 'Administrator',
    |     'type' => 'checkbox', // text | email | checkbox | select
    |     'rules' => ['boolean'],
    |     'default' => false,
    | ],
    |
    */

    'invite_fields' => [],

    'accept_fields' => [],

];
