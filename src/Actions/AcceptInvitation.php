<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use VmeRetail\UserInvites\Data\AcceptInvitationData;
use VmeRetail\UserInvites\Exceptions\ExpiredInvitationException;
use VmeRetail\UserInvites\Exceptions\InvalidInvitationException;
use VmeRetail\UserInvites\Models\UserInvitation;
use VmeRetail\UserInvites\Support\ContextRegistry;
use VmeRetail\UserInvites\Support\UserAttributePartitioner;

/**
 * Activates an invited user: sets their password, verifies their email,
 * applies accept-time field values, and marks the invitation accepted.
 * Non-column values (from both invite time and accept time) are handed to
 * the context's applyAttributesUsing hook.
 */
final readonly class AcceptInvitation
{
    public function __construct(
        private ContextRegistry $contexts,
        private UserAttributePartitioner $partitioner,
    ) {}

    public function execute(UserInvitation $invitation, AcceptInvitationData $data): Model
    {
        if ($invitation->isExpired()) {
            throw new ExpiredInvitationException('This invitation link has expired.');
        }

        if ($invitation->isAccepted()) {
            throw new InvalidInvitationException('This invitation has already been accepted.');
        }

        $context = $this->contexts->get($invitation->context);

        [$columns, $extras] = $this->partitioner->partition(
            $invitation->user,
            $data->fields,
            $context->acceptFields,
        );

        return DB::transaction(function () use ($invitation, $data, $context, $columns, $extras): Model {
            $user = $invitation->user;

            $user->forceFill([
                'password' => $user->hasCast('password', 'hashed')
                    ? $data->password
                    : Hash::make($data->password),
                'email_verified_at' => now(),
                ...$columns,
            ])->save();

            if ($context->applyAttributesUsing !== null) {
                $pendingExtras = [...($invitation->invite_attributes ?? []), ...$extras];

                if ($pendingExtras !== []) {
                    ($context->applyAttributesUsing)($user, $pendingExtras);
                }
            }

            $invitation->update(['accepted_at' => now()]);

            return $user->refresh();
        });
    }
}
