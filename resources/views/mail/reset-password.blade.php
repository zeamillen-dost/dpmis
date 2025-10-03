@extends('mail.layouts.app')

@section('content')
  <p style="font-size:16px;">Dear <strong>{{ $user->name }}</strong>,</p>

  <p style="font-size:16px;">
    We received a request to reset your password. Please click the button below to reset it:
  </p>

  <p style="text-align:center; margin:30px 0;">
    <a href="{{ $url }}" style="background:#003366; color:#fff; padding:12px 24px; text-decoration:none; border-radius:4px; font-weight:bold;">
      Reset Password
    </a>
  </p>

  <p style="font-size:14px; color:#555;">
    This password reset link will expire in 60 minutes.<br>
    If you did not request a password reset, please ignore this email.
  </p>

  <p style="margin-top:20px;">Thank you,<br><strong>DPMIS Team</strong></p>
@endsection
