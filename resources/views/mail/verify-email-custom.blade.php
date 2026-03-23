@php
$body = '
  <p style="font-size:16px;">Dear <strong>' . e($user->name) . '</strong>,</p>

  <p style="font-size:16px;">' .
    ($isResend
      ? 'A new verification link has been generated for your account. Please click the button below to verify your account:'
      : 'Please click the button below to verify your account:'
    ) .
  '</p>

  <p style="text-align:center; margin:30px 0;">
    <a href="' . e($verificationUrl) . '" style="background:#003366; color:#fff; padding:12px 24px; text-decoration:none; border-radius:4px; font-weight:bold;">
      Verify My Account
    </a>
  </p>

  <p style="color: #dc2626; font-weight: bold;">
    After verification, an administrator will be notified to activate your account. You’ll get a confirmation once it is done.
  </p>

  <p><strong>Your account details:</strong></p>
  <ul>
    <li><strong>Name:</strong> ' . e($user->name) . '</li>
    <li><strong>Username:</strong> ' . e($user->username) . '</li>
    <li><strong>Email:</strong> ' . e($user->email) . '</li>
  </ul>
';
@endphp

@extends('mail.app')