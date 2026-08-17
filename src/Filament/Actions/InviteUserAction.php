<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Filament\Actions;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmeRetail\UserInvites\Actions\InviteUser;
use VmeRetail\UserInvites\Data\PendingInvite;
use VmeRetail\UserInvites\Filament\Support\InviteFeedback;
use VmeRetail\UserInvites\Support\ContextRegistry;
use VmeRetail\UserInvites\Support\FieldDefinition;
use VmeRetail\UserInvites\Support\FieldType;
use VmeRetail\UserInvites\Support\InviteContext;

/**
 * Header action for the host's user resource: opens a modal asking for the
 * invitee's email plus any configured invite-time fields, then runs the full
 * invite flow. Attach it wherever invites should be created:
 *
 *     ->headerActions([InviteUserAction::make()])
 */
final class InviteUserAction extends Action
{
    private ?string $context = null;

    public static function getDefaultName(): ?string
    {
        return 'inviteUser';
    }

    public function context(string $context): static
    {
        $this->context = $context;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('Invite user'))
            ->icon('heroicon-o-envelope')
            ->modalHeading(__('Invite user'))
            ->modalSubmitActionLabel(__('Send invitation'))
            ->modalWidth(Width::Medium)
            ->schema(function (): array {
                $context = $this->resolveContext();
                $userTable = $context->newUserModel()->getTable();

                $components = [
                    TextInput::make('email')
                        ->label(__('Email'))
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(table: $userTable, column: 'email'),
                ];

                foreach ($context->inviteFields as $field) {
                    $components[] = $this->makeFieldComponent($field);
                }

                return $components;
            })
            ->action(function (array $data, Component $livewire): void {
                $context = $this->resolveContext();
                $email = $data['email'];
                unset($data['email']);

                $issued = app(InviteUser::class)->execute(new PendingInvite(
                    email: $email,
                    attributes: $data,
                    context: $context->name,
                    invitedById: Auth::guard($context->guard)->id(),
                ));

                InviteFeedback::send($livewire, $issued);
            });
    }

    private function resolveContext(): InviteContext
    {
        return app(ContextRegistry::class)->get(
            $this->context ?? Filament::getCurrentOrDefaultPanel()?->getId() ?? 'default',
        );
    }

    private function makeFieldComponent(FieldDefinition $field): Toggle|Select|TextInput
    {
        return match ($field->type) {
            FieldType::Checkbox => Toggle::make($field->key)
                ->label($field->label)
                ->default((bool) $field->default)
                ->rules($field->rules),
            FieldType::Select => Select::make($field->key)
                ->label($field->label)
                ->options($field->options)
                ->default($field->default)
                ->rules($field->rules),
            default => TextInput::make($field->key)
                ->label($field->label)
                ->email($field->type === FieldType::Email)
                ->default($field->default)
                ->rules($field->rules),
        };
    }
}
