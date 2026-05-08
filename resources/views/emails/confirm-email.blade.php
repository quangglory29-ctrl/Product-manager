<p>Hello {{ $user->name }},</p>
<p>Please confirm your email address by clicking the link below:</p>
<p><a href="{{ url('/confirm-email?token=' . $token) }}">Confirm Email</a></p>
<p>This link will expire in 24 hours.</p>
