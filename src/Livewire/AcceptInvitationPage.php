<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use VmeRetail\UserInvites\Actions\AcceptInvitation;
use VmeRetail\UserInvites\Data\AcceptInvitationData;
use VmeRetail\UserInvites\Exceptions\ExpiredInvitationException;
use VmeRetail\UserInvites\Exceptions\InvalidInvitationException;
use VmeRetail\UserInvites\Models\UserInvitation;
use VmeRetail\UserInvites\Support\ContextRegistry;
use VmeRetail\UserInvites\Support\InviteContext;

/**
 * Public (unauthenticated) page where an invitee activates their account:
 * email shown read-only, password + confirmation, plus any accept-time
 * fields configured for the invitation's context.
 */
final class AcceptInvitationPage extends Component
{
    public UserInvitation $invitation;

    public string $password = '';

    public string $password_confirmation = '';

    /** @var array<string, mixed> */
    public array $fields = [];

    /** 'form' | 'expired' | 'accepted' */
    public string $state = 'form';

    public ?string $errorMessage = null;

    public function mount(UserInvitation $invitation): void
    {
        $this->invitation = $invitation;

        foreach ($this->context()->acceptFields as $key => $field) {
            $this->fields[$key] = $field->default;
        }

        if ($invitation->isExpired()) {
            $this->state = 'expired';

            return;
        }

        if ($invitation->isAccepted()) {
            $this->state = 'accepted';
        }
    }

    public function submit(AcceptInvitation $acceptInvitation): void
    {
        $context = $this->context();

        $rules = ['password' => ['required', 'string', 'confirmed', Password::defaults()]];
        $attributes = [];

        foreach ($context->acceptFields as $key => $field) {
            $rules["fields.{$key}"] = $field->rules;
            $attributes["fields.{$key}"] = mb_strtolower($field->label);
        }

        $this->validate($rules, attributes: $attributes);

        try {
            $user = $acceptInvitation->execute(
                $this->invitation,
                new AcceptInvitationData(password: $this->password, fields: $this->fields),
            );
        } catch (ExpiredInvitationException) {
            $this->state = 'expired';

            return;
        } catch (InvalidInvitationException $exception) {
            $this->state = 'accepted';
            $this->errorMessage = $exception->getMessage();

            return;
        }

        Auth::guard($context->guard)->login($user);
        session()->regenerate();

        $this->redirect(value($context->redirect, $user) ?? '/');
    }

    public function render(): View
    {
        return view('user-invites::livewire.accept-invitation-page', [
            'acceptFields' => $this->context()->acceptFields,
        ])->layout($this->context()->layout, [
            'title' => __('Accept Invitation'),
        ]);
    }

    private function context(): InviteContext
    {
        return app(ContextRegistry::class)->get($this->invitation->context ?? 'default');
    }
}
