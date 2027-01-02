{{-- Mail programs read only colours written here, not the theme file. --}}
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Set a new password</title></head>
<body style="margin:0;padding:28px 12px;background:#EFF3F9;color:#182B49;font-family:Arial,Helvetica,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:460px;border:1px solid #DAE4F2;border-radius:12px;background:#ffffff">
    <tr><td style="padding:28px 30px">
      <p style="margin:0 0 18px;font-size:22px;font-weight:bold;letter-spacing:1px">QYH</p>
      <p style="margin:0 0 12px;font-size:15px;line-height:1.5">Hello {{ $name }},</p>
      <p style="margin:0 0 22px;font-size:15px;line-height:1.5">Somebody asked for a new password for your login. Press the button to set it.</p>
      <p style="margin:0 0 22px"><a href="{{ $url }}" style="display:inline-block;padding:13px 24px;border-radius:8px;background:#2B5797;color:#ffffff;font-size:15px;font-weight:bold;text-decoration:none">Set a new password</a></p>
      <p style="margin:0 0 12px;color:#586A87;font-size:13px;line-height:1.5">The link works once, for {{ $minutes }} minutes. If you did not ask for it, do nothing: your password stays the same.</p>
      <p style="margin:0;color:#586A87;font-size:12px;line-height:1.5;word-break:break-all">Button not working? Copy this address into the browser:<br>{{ $url }}</p>
    </td></tr>
  </table>
</td></tr></table>
</body>
</html>
