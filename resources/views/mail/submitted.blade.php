@extends('mail.layouts.app')

@section('content')
  <p style="font-size:16px;">Dear <strong>{{ $proposal->proponent }}</strong>,</p>

    <p>A new Proposal has been submitted to your <strong>Project Management Information System</strong>:</p>


  <p>
    <strong>Tracking ID:</strong> {{ $trackingId }} <br>
    <strong>Title:</strong> {{ $proposal->title }}
  </p>

  <p style="margin-top:20px;">You can track your submission at any time.</p>

  <p style="margin-top:20px;">Thank you,<br><strong>DPMIS Team</strong></p>
@endsection
