# Changelog

All notable changes to `vmeretail/laravel-user-invites` are documented here.

## v0.2 — 2026-08-17

### Breaking: the config file is gone

`config/user-invites.php` no longer exists and is no longer read. Package
defaults (24h expiry, `App\Models\User`, auto mail detection, package
layout) now live in `InviteContext::default()`, and all customisation
happens per panel through `UserInvitesPlugin`'s fluent API or, for
headless usage, by registering a customised context.

**What existing consumers must change:**

1. Delete your published `config/user-invites.php` — it is silently
   ignored now.
2. Move any values you had customised in it onto the plugin registration
   for each panel:

   ```php
   UserInvitesPlugin::make()
       ->userModel(User::class)         // was 'user_model'
       ->expiresAfterHours(48)          // was 'expiry_hours'
       ->delivery('link')               // was 'delivery'
       ->notification(MyNotification::class) // was 'notification'
       ->layout('layouts.public')       // was 'layout'
       ->inviteFields([...])            // was 'invite_fields'
       ->acceptFields([...])            // was 'accept_fields'
   ```

3. If you invite users headlessly (outside Filament), register a
   customised `default` context from a service provider instead of
   editing config:

   ```php
   $context = InviteContext::default();
   $context->userModel = User::class;
   $context->expiryHours = 72;

   $this->app->make(ContextRegistry::class)->put($context);
   ```

4. The accept route's path (`/user-invites/accept/{invitation}`) and
   middleware (`web`, `signed`, `throttle:10,1`) are now fixed in the
   package. If you had overridden `route.path` or `route.middleware`,
   that customisation is no longer available.

### Changed

- The invite modal is now medium-width instead of the default.
- When an invitation link must be shared manually (no mail driver, or the
  copy-link action), it now opens in a modal with the link and a Copy
  button that confirms with a "Copied" state — add the new
  `VmeRetail\UserInvites\Filament\Concerns\HasInviteLinkModal` trait to
  the Filament page hosting the invite actions (usually your users list
  page) to enable it. Without the trait, the previous persistent
  notification with a copy button is used as a fallback.
- `Filament\Support\InvitationNotifications` was replaced by
  `Filament\Support\InviteFeedback` (internal helper; only relevant if
  you called it directly).

## v0.1 — 2026-08-16

Initial release: invite users by email with expiring, hashed tokens — a
framework-agnostic core (actions, model, migration, notification, public
Flux accept page) plus a Filament v5 plugin with per-panel contexts,
config-driven invite/accept fields, and a manual copy-link fallback when
no real mail driver is configured.
