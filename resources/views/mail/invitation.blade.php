<x-mail::message>
# You're invited

You have been invited to join {{ config('app.name') }}. Click the button
below to accept the invitation and set your password.

<x-mail::button :url="$acceptUrl">
Accept invitation
</x-mail::button>

This invitation expires on {{ $expiresAt->format('j M Y H:i') }}.

If you were not expecting this invitation, you can ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
