@component('mail::message')
<div style="background-color: #d6ebff; padding: 20px; font-family: sans-serif;">
  <p style="font-size: 14px; font-style: italic;">
    Please do not reply to this email. For assistance, call (02) 8837-2071 local 2031 / 7532 or email
    <a href="mailto:pmis@dost.gov.ph" style="color: #1d4ed8;">pmis@dost.gov.ph</a>.
  </p>

  <p style="margin-top: 20px; font-size: 16px;">Date: {{ \Carbon\Carbon::now()->format('F j, Y') }}</p>

  <p style="font-size: 16px;">Dear <strong>{{ $user->name }}</strong>,</p>

  <p style="font-size: 16px;">Please click the link below to verify your account:</p>

  @component('mail::button', ['url' => $verificationUrl])
    Verify My Account
  @endcomponent

  <p style="color: #dc2626; font-weight: bold;">
    After verification, an administrator will be notified to activate your account. You’ll get a confirmation once it is done. 
  </p>

  <p><strong>Your account details:</strong></p>
  <ul>
    <li><strong>Name:</strong> {{ $user->name }}</li>
    <li><strong>Username:</strong> {{ $user->username }}</li>
    <li><strong>Email:</strong> {{ $user->email }}</li>
  </ul>

  <p>If you forgot your password, visit <a href="{{ url('/password/reset') }}" style="color: #1d4ed8;">Reset Password</a>.</p>

  <p>Thanks,<br><strong>DPMIS Team</strong></p>
</div>
@endcomponent
