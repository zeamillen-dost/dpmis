<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>{{ $subject ?? 'DOST Email' }}</title>
</head>
<body style="font-family: Arial, sans-serif; background-color:#f4f4f4; margin:0; padding:0;">
  <table width="100%" cellpadding="0" cellspacing="0">
    <tr>
      <td align="center" style="padding:20px;">
        <table width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:6px; overflow:hidden;">
          
          <!-- Header -->
          <tr>
            <td align="center" style="background-color:#003366; padding:20px;">
              <img src="{{ asset('images/banner-email.png') }}" alt="DOST Banner" width="550">
            </td>
          </tr>

          <!-- Body -->
          <tr>
            <td style="padding:30px; color:#333;">
              @yield('content')
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="background-color:#f4f4f4; padding:15px; text-align:center; font-size:12px; color:#666;">
              <p>
                <em>
                  Please do not reply to this email. For assistance, call (02) 8837-2071 local 2031 / 7532 
                  or email <a href="mailto:pmis@dost.gov.ph">pmis@dost.gov.ph</a>.
                </em>
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
