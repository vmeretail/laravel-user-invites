# Laravel User Invites

Invite users by email instead of creating them with a password. An admin
creates a user with just an email address (plus any fields you configure,
such as an "is admin" toggle); the package issues an invitation with a
hashed, expiring token and emails the invitee an accept link. The invitee
opens a public page, sees their email pre-filled, sets a password (plus any
accept-time fields you configure), and is logged in.

It ships as **two composing parts**:

1. A framework-agnostic core — actions, model, migration, notification, and
   a public Livewire accept page — that works in any Laravel app.
2. A Filament v5 plugin (`UserInvitesPlugin`) plus prebuilt actions and a
   status column you attach to your own user resource, with per-panel
   configuration so two panels can each run an independent invite system.

> If no real mail driver is configured (mailer is `log`, `array`, `null`, or
> unset), the package does not pretend to send email: invite actions surface
> the accept URL in a persistent notification with copy-to-clipboard so you
> can share the link manually.

## Requirements

- PHP 8.3+
- Laravel 11+ (tested against Laravel 13 via Filament v5)
- Filament v5
- Livewire v4 and Livewire Flux (free tier — no Flux Pro components are used)
- Tailwind CSS in the consuming app (the accept page and default layout use
  Tailwind utility classes and Flux components; Flux requires Tailwind)

## Installation

The package is distributed as a Git VCS repository. Add it to the consuming
application's `composer.json`:

```json
{
    "repositories": {
        "laravel-user-invites": {
            "type": "vcs",
            "url": "git@github.com:vmeretail/laravel-user-invites.git"
        },
        "filament": {
            "type": "composer",
            "url": "https://packages.filamentphp.com/composer"
        }
    }
}
```

```bash
composer require vmeretail/laravel-user-invites
```

### Publish the migration

```bash
php artisan vendor:publish --tag=user-invites-migrations
php artisan migrate
```

There is no config file: the package ships sensible defaults (24h expiry,
`App\Models\User`, auto mail detection) and everything is overridden per
panel through the plugin's fluent API — or, for headless usage, by
registering a customised context (see below).

### Make the users password column nullable

Invited users exist before they have chosen a password, so the `password`
column must be nullable. Add a migration to your app:

```php
Schema::table('users', function (Blueprint $table): void {
    $table->string('password')->nullable()->change();
});
```

## Usage

### 1. Add the invitation relation to your user model

```php
use VmeRetail\UserInvites\Concerns\HasInvitation;

class User extends Authenticatable
{
    use HasInvitation;
}
```

### 2. Register the plugin on your panel

```php
use VmeRetail\UserInvites\UserInvitesPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugin(
            UserInvitesPlugin::make()
                ->expiresAfterHours(24)
                ->inviteFields([
                    'is_admin' => [
                        'label' => 'Administrator',
                        'type' => 'checkbox',
                        'rules' => ['boolean'],
                    ],
                ])
                ->acceptFields([
                    'name' => [
                        'label' => 'Full name',
                        'rules' => ['required', 'string', 'max:255'],
                    ],
                ]),
        );
}
```

Each panel that registers the plugin gets its own context (named after the
panel id) with its own fields, expiry, guard, delivery mode, redirect, and
layout — invitations remember which context issued them, so two panels can
run completely independent invite systems. The guard defaults to the
panel's auth guard and the post-accept redirect defaults to the panel's
home URL; override them with `->guard()` and `->redirect()`.

Other fluent options: `->context()` (custom context name), `->userModel()`,
`->delivery('auto'|'mail'|'link')`, `->notification()` (custom notification
class), `->layout()` (Blade layout for the accept page), and
`->applyAttributesUsing(fn ($user, array $extras) => ...)` for values that
are not user columns (e.g. assigning a role).

### 3. Attach the actions and column to your user resource

Add the `HasInviteLinkModal` trait to the page hosting the actions (usually
the users list page) so manually shared links open in a modal with a
copy-with-confirmation button — styled like the rest of your panel:

```php
use VmeRetail\UserInvites\Filament\Concerns\HasInviteLinkModal;

class ListUsers extends ListRecords
{
    use HasInviteLinkModal;
}
```

Then attach the actions:

```php
use VmeRetail\UserInvites\Filament\Actions\CopyInviteLinkAction;
use VmeRetail\UserInvites\Filament\Actions\InviteUserAction;
use VmeRetail\UserInvites\Filament\Actions\ResendInvitationAction;
use VmeRetail\UserInvites\Filament\Tables\InvitationStatusColumn;

public static function table(Table $table): Table
{
    return $table
        ->modifyQueryUsing(fn (Builder $query) => $query->with('invitation'))
        ->columns([
            // ...
            InvitationStatusColumn::make(),
        ])
        ->headerActions([
            InviteUserAction::make(),
        ])
        ->recordActions([
            ResendInvitationAction::make(),
            CopyInviteLinkAction::make(),
        ]);
}
```

`InviteUserAction` opens a modal asking for the email plus your configured
invite fields. If the invitation was emailed you get a success toast; in
link mode the invite-link modal opens (or, without the trait, a persistent
notification with a copy button). `CopyInviteLinkAction` produces a fresh
link on demand regardless of the delivery mode.

Alternatively, keep a full create page and route it through the package:

```php
protected function handleRecordCreation(array $data): Model
{
    return app(\VmeRetail\UserInvites\Actions\InviteUser::class)
        ->execute(new \VmeRetail\UserInvites\Data\PendingInvite(
            email: $data['email'],
            attributes: ['name' => $data['name']],
            context: 'app',
        ))->invitation->user;
}
```

### 4. Headless (non-Filament) usage

The core works without Filament. Invitations issued without a context name
use the `default` context (package defaults); customise it by registering
your own from a service provider:

```php
use VmeRetail\UserInvites\Support\ContextRegistry;
use VmeRetail\UserInvites\Support\FieldDefinition;
use VmeRetail\UserInvites\Support\InviteContext;

public function boot(): void
{
    $context = InviteContext::default();
    $context->expiryHours = 72;
    $context->acceptFields = FieldDefinition::collect([
        'name' => ['rules' => ['required', 'string', 'max:255']],
    ]);

    $this->app->make(ContextRegistry::class)->put($context);
}
```

```php
use VmeRetail\UserInvites\Actions\InviteUser;
use VmeRetail\UserInvites\Data\PendingInvite;

$issued = app(InviteUser::class)->execute(new PendingInvite(
    email: 'jane@example.com',
));

$issued->wasMailed;  // false when no real mailer is configured
$issued->acceptUrl;  // share manually in that case
```

### 5. Custom accept URLs (multi-tenancy)

The accept link is generated through the `InvitationUrlGenerator` contract.
The default implementation signs `user-invites.accept` with
`URL::temporarySignedRoute()`. Rebind it to customise — e.g. tenant-domain
signed URLs:

```php
$this->app->bind(
    \VmeRetail\UserInvites\Contracts\InvitationUrlGenerator::class,
    TenantInvitationUrlGenerator::class,
);
```

## How it works

- Inviting creates the user immediately (`password` null, unverified) plus a
  1:1 `user_invitations` row. The 60-character token is stored as a sha256
  hash; the plaintext only ever exists in the accept URL.
- The accept route is a public Livewire page, protected by `signed` and
  `throttle` middleware. The signed URL and the database expiry expire at
  the same moment (24 hours by default, `->expiresAfterHours()` per panel).
- Field values whose key matches a real users-table column are written to
  the user (invite-time fields at creation, accept-time fields on accept).
  Everything else is stored as JSON on the invitation and passed to
  `applyAttributesUsing` when the invite is accepted.
- Resending (and generating a copy link) rotates the token, so previously
  shared links stop working.

## Notes

- **What is NOT included:** a user resource (attach the actions to your
  own), roles/permissions (use `applyAttributesUsing`), and the
  `users.password` nullable migration (see Installation).
- The default accept-page layout (`user-invites::layouts.accept`) is a
  minimal shell with `@fluxAppearance`/`@fluxScripts`; it expects the host
  app's Tailwind build to be available. Most apps should point the context
  at their own public layout via `->layout('layouts.public')`.
- Publish the views with
  `php artisan vendor:publish --tag=user-invites-views` to customise the
  accept page or invitation email.
- The copy-to-clipboard button requires a secure context (HTTPS or
  localhost) — `navigator.clipboard` is unavailable on plain HTTP.

## Changelog

Breaking changes and upgrade instructions are documented in
[CHANGELOG.md](CHANGELOG.md).

## Testing

```bash
composer install
composer test
```

## License

MIT — see [LICENSE](LICENSE).
