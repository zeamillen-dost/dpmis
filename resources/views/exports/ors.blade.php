<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <style>
    table { border-collapse: collapse; width: 100%; }
    td, th { border: 1px solid #000; padding: 5px; }
    .center { text-align: center; }
  </style>
</head>
<body>
  <h3 class="center">OBLIGATION REQUEST AND STATUS</h3>
  <p>Payee: {{ $ors->payee }}</p>
  <p>Office: {{ $ors->office }}</p>
  <p>Address: {{ $ors->address }}</p>
  <p>Amount: ₱{{ $orsAmount }}</p>
</body>
</html>
