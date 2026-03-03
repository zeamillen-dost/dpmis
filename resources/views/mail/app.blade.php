<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ $subject ?? 'DOST Project Management Information System' }}</title>
</head>
<body style="margin:0; padding:0; background-color:#e9f3ff; font-family: Arial, sans-serif; color:#333;">
  <table width="100%" cellspacing="0" cellpadding="0" style="background-color:#e9f3ff; padding:20px 0;">
    <tr>
      <td align="center">
        <table width="700" cellspacing="0" cellpadding="0" style="background-color:#ffffff; border:1px solid #ccc; border-radius:6px; overflow:hidden;">

          <!-- Header -->
          <tr>
            <td align="center" style="background-color:#e6f0ff; padding:20px;">
              <img src="{{ asset('images/banner-email.png') }}" alt="DOST Project Management Information System" width="650">
              <!-- <h1 style="color:#003366; font-size:24px; margin:10px 0 0;">DOST Project Management Information System</h1>
              <h2 style="color:#000; font-size:18px; margin:0;">Department of Science and Technology</h2> -->
            </td>
          </tr>

          <!-- Body -->
          <tr>
            <td style="padding:30px; background-color:#e6f0ff; color:#000;">
              {!! $body !!}
            </td>

          </tr>

          <!-- Footer -->
          <tr>
            <td style="background-color:#e6f0ff; padding:15px; text-align:center; font-size:12px; color:#333;">
              <p><strong>DOST Project Management Information System</strong><br>
              <a href="https://dpmisv2.dost.gov.ph/" style="color:#003366;">https://dpmisv2.dost.gov.ph/</a></p>
              <hr style="border:0; border-top:1px solid #ccc; margin:10px 0;">
              <p><em>
                Please do not reply to this email. For assistance, call (02) 8837-2071 local 2031 / 7532 
                or email <a href="mailto:pmis@dost.gov.ph">pmis@dost.gov.ph</a>.
              </em></p>
              <p style="color:#555; font-size:11px;">
                The message (including attachments) contains confidential information intended only for the named recipient(s). 
                If you have received this in error, please delete it immediately and notify the sender.
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
