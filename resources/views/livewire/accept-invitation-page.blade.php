<div class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-6 py-12">
    @if ($state === 'expired')
        <flux:card class="space-y-2 text-center">
            <flux:heading size="lg">{{ __('Invitation expired') }}</flux:heading>
            <flux:text>
                {{ __('This invitation link has expired. Please ask for a new invitation to be sent.') }}
            </flux:text>
        </flux:card>
    @elseif ($state === 'accepted')
        <flux:card class="space-y-2 text-center">
            <flux:heading size="lg">{{ __('Invitation already accepted') }}</flux:heading>
            <flux:text>
                {{ $errorMessage ?? __('This invitation has already been accepted. You can sign in with your credentials.') }}
            </flux:text>
        </flux:card>
    @else
        <flux:card class="space-y-6">
            <div class="space-y-2">
                <flux:heading size="lg">{{ __('Accept your invitation') }}</flux:heading>
                <flux:text>
                    {{ __('Activate your account for :email by completing the form below.', ['email' => $invitation->user->email]) }}
                </flux:text>
            </div>

            <form wire:submit="submit" class="space-y-6">
                <flux:field>
                    <flux:label>{{ __('Email') }}</flux:label>
                    <flux:input type="email" value="{{ $invitation->user->email }}" disabled />
                </flux:field>

                @foreach ($acceptFields as $key => $field)
                    <flux:field>
                        <flux:label>{{ $field->label }}</flux:label>

                        @if ($field->type === \VmeRetail\UserInvites\Support\FieldType::Checkbox)
                            <flux:checkbox wire:model="fields.{{ $key }}" />
                        @elseif ($field->type === \VmeRetail\UserInvites\Support\FieldType::Select)
                            <flux:select wire:model="fields.{{ $key }}">
                                <option value="">{{ __('Select…') }}</option>
                                @foreach ($field->options as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </flux:select>
                        @else
                            <flux:input
                                type="{{ $field->type === \VmeRetail\UserInvites\Support\FieldType::Email ? 'email' : 'text' }}"
                                wire:model="fields.{{ $key }}"
                            />
                        @endif

                        <flux:error name="fields.{{ $key }}" />
                    </flux:field>
                @endforeach

                <flux:field>
                    <flux:label>{{ __('Password') }}</flux:label>
                    <flux:input type="password" wire:model="password" autocomplete="new-password" />
                    <flux:error name="password" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Confirm password') }}</flux:label>
                    <flux:input type="password" wire:model="password_confirmation" autocomplete="new-password" />
                    <flux:error name="password_confirmation" />
                </flux:field>

                <flux:button type="submit" variant="primary" class="w-full">
                    {{ __('Accept invitation') }}
                </flux:button>
            </form>
        </flux:card>
    @endif
</div>
