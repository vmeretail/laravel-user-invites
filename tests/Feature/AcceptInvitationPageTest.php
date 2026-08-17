<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use VmeRetail\UserInvites\Actions\InviteUser;
use VmeRetail\UserInvites\Data\IssuedInvitation;
use VmeRetail\UserInvites\Data\PendingInvite;
use VmeRetail\UserInvites\Livewire\AcceptInvitationPage;
use VmeRetail\UserInvites\Support\FieldDefinition;
use VmeRetail\UserInvites\Tests\TestCase;

final class AcceptInvitationPageTest extends TestCase
{
    public function test_the_signed_accept_url_renders_the_form(): void
    {
        $issued = $this->invite('page@example.com');

        $this->get($issued->acceptUrl)
            ->assertOk()
            ->assertSee('page@example.com');
    }

    public function test_unsigned_urls_are_rejected(): void
    {
        $issued = $this->invite('unsigned@example.com');

        $this->get(route('user-invites.accept', ['invitation' => $issued->plaintextToken]))
            ->assertForbidden();
    }

    public function test_unknown_tokens_return_404(): void
    {
        $this->invite('missing@example.com');

        $badUrl = URL::temporarySignedRoute('user-invites.accept', now()->addDay(), [
            'invitation' => 'not-a-real-token',
        ]);

        $this->get($badUrl)->assertNotFound();
    }

    public function test_submitting_sets_the_password_logs_in_and_redirects(): void
    {
        $issued = $this->invite('happy@example.com');

        Livewire::test(AcceptInvitationPage::class, ['invitation' => $issued->invitation])
            ->assertSet('state', 'form')
            ->set('password', 'super-secret-password')
            ->set('password_confirmation', 'super-secret-password')
            ->call('submit')
            ->assertRedirect('/');

        $this->assertTrue(Auth::check());
        $this->assertSame('happy@example.com', Auth::user()->email);
    }

    public function test_password_confirmation_is_required(): void
    {
        $issued = $this->invite('confirm@example.com');

        Livewire::test(AcceptInvitationPage::class, ['invitation' => $issued->invitation])
            ->set('password', 'super-secret-password')
            ->set('password_confirmation', 'different')
            ->call('submit')
            ->assertHasErrors(['password' => 'confirmed']);

        $this->assertFalse(Auth::check());
    }

    public function test_configured_accept_field_rules_are_enforced(): void
    {
        $this->defaultContext(fn ($context) => $context->acceptFields = FieldDefinition::collect([
            'name' => ['rules' => ['required', 'string', 'max:255']],
        ]));

        $issued = $this->invite('rules@example.com');

        Livewire::test(AcceptInvitationPage::class, ['invitation' => $issued->invitation])
            ->set('password', 'super-secret-password')
            ->set('password_confirmation', 'super-secret-password')
            ->call('submit')
            ->assertHasErrors(['fields.name' => 'required']);

        Livewire::test(AcceptInvitationPage::class, ['invitation' => $issued->invitation])
            ->set('password', 'super-secret-password')
            ->set('password_confirmation', 'super-secret-password')
            ->set('fields.name', 'Grace Hopper')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame('Grace Hopper', Auth::user()->name);
    }

    public function test_expired_invitations_show_the_expired_state(): void
    {
        $issued = $this->invite('old@example.com');
        $this->travel(25)->hours();

        Livewire::test(AcceptInvitationPage::class, ['invitation' => $issued->invitation])
            ->assertSet('state', 'expired')
            ->assertSee('expired');
    }

    public function test_accepted_invitations_show_the_accepted_state(): void
    {
        $issued = $this->invite('used@example.com');
        $issued->invitation->update(['accepted_at' => now()]);

        Livewire::test(AcceptInvitationPage::class, ['invitation' => $issued->invitation])
            ->assertSet('state', 'accepted')
            ->assertSee('already accepted');
    }

    private function invite(string $email): IssuedInvitation
    {
        Notification::fake();

        return app(InviteUser::class)->execute(new PendingInvite(email: $email));
    }
}
