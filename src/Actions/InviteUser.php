<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use VmeRetail\UserInvites\Data\IssuedInvitation;
use VmeRetail\UserInvites\Data\PendingInvite;
use VmeRetail\UserInvites\Support\ContextRegistry;
use VmeRetail\UserInvites\Support\DeliveryMode;
use VmeRetail\UserInvites\Support\DeliveryModeResolver;
use VmeRetail\UserInvites\Support\UserAttributePartitioner;

/**
 * The full invite flow: creates the user (password null, unverified), issues
 * a hashed-token invitation, and delivers it — by mail when a real mailer is
 * configured, otherwise by returning the accept URL for manual sharing.
 */
final readonly class InviteUser
{
    public function __construct(
        private ContextRegistry $contexts,
        private IssueUserInvitation $issueUserInvitation,
        private DeliveryModeResolver $deliveryModeResolver,
        private UserAttributePartitioner $partitioner,
    ) {}

    public function execute(PendingInvite $invite): IssuedInvitation
    {
        $context = $this->contexts->get($invite->context);

        $validated = Validator::make(
            $invite->attributes,
            array_map(fn ($field) => $field->rules, $context->inviteFields),
        )->validate();

        [$columns, $extras] = $this->partitioner->partition(
            $context->newUserModel(),
            $validated,
            $context->inviteFields,
        );

        $issued = DB::transaction(function () use ($invite, $context, $columns, $extras): IssuedInvitation {
            $user = $context->newUserModel();
            $user->forceFill([
                'email' => $invite->email,
                'password' => null,
                'email_verified_at' => null,
                ...$columns,
            ])->save();

            return $this->issueUserInvitation->execute(
                $user,
                $context,
                $extras,
                $invite->invitedById,
            );
        });

        if ($this->deliveryModeResolver->resolve($context) === DeliveryMode::Mail) {
            $issued->invitation->user->notify(new ($context->notification)(
                acceptUrl: $issued->acceptUrl,
                expiresAt: $issued->invitation->expires_at,
            ));

            return $issued->withMailed(true);
        }

        return $issued;
    }
}
