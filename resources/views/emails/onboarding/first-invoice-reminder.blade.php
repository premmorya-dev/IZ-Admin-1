<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="x-apple-disable-message-reformatting">
<meta name="format-detection" content="telephone=no,address=no,email=no,date=no,url=no">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>Create your first invoice</title>
<!--[if mso]>
<noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript>
<style>table,td,div,p,a{font-family:Arial,Helvetica,sans-serif !important;}</style>
<![endif]-->
<style>
  body,table,td,a{-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;}
  table,td{mso-table-lspace:0pt;mso-table-rspace:0pt;}
  img{-ms-interpolation-mode:bicubic;border:0;outline:none;text-decoration:none;}
  a[x-apple-data-detectors]{color:inherit !important;text-decoration:none !important;}

  @media only screen and (max-width:620px){
    .outer-pad{padding:0 !important;}
    .container{width:100% !important;max-width:100% !important;border-radius:0 !important;}
    .px{padding-left:20px !important;padding-right:20px !important;}
    .hero-title{font-size:22px !important;line-height:30px !important;}
    .col{display:block !important;width:100% !important;max-width:100% !important;}
    .btn-wrap{width:100% !important;}
    .btn{display:block !important;padding:16px 20px !important;font-size:16px !important;text-align:center !important;}
    .step-text{font-size:14px !important;}
  }
</style>
</head>
<body style="margin:0;padding:0;width:100%;background-color:#F3F4F6;font-family:Arial,Helvetica,sans-serif;">

<!-- Preheader (inbox preview text) -->
<div style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">
  It takes less than 2 minutes. Add your client, list your items, and hit send.
  &#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#F3F4F6;">
<tr>
<td align="center" class="outer-pad" style="padding:32px 16px;">

  <!--[if mso]><table role="presentation" width="600" align="center" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
  <table role="presentation" class="container" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:#ffffff;border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.08);">

    <!-- Header with logo -->
    <tr>
      <td align="center" bgcolor="#ffffff" style="background-color:#ffffff;padding:28px 20px 24px 20px;">
        <img src="{{ config('app.url') }}logo.png" alt="InvoiceZy" width="140" style="display:block;margin:0 auto;width:140px;max-width:100%;height:auto;border:0;">
      </td>
    </tr>

    <!-- Accent bar -->
    <tr>
      <td bgcolor="#4338CA" style="height:3px;background-color:#4338CA;background-image:linear-gradient(90deg,#4338CA,#7C3AED);font-size:0;line-height:0;">&nbsp;</td>
    </tr>

    <!-- Hero -->
    <tr>
      <td class="px" style="padding:36px 40px 8px 40px;">
        <p style="margin:0 0 8px 0;font-size:13px;line-height:18px;font-weight:bold;color:#4338CA;letter-spacing:0.5px;text-transform:uppercase;">Reminder</p>
        <h1 class="hero-title" style="margin:0 0 12px 0;font-size:26px;line-height:34px;color:#111827;">Still haven't sent your first invoice, {{ $user->first_name }}? ⏳</h1>
        <p style="margin:0 0 8px 0;font-size:15px;line-height:24px;color:#4B5563;">
          It takes less than 2 minutes on InvoiceZy. Add your client, list your items, and hit send — we handle the formatting, tax, and PDF for you.
        </p>
      </td>
    </tr>

    <!-- Primary CTA (above the fold) -->
    <tr>
      <td class="px" align="center" style="padding:16px 40px 8px 40px;">
        <table role="presentation" class="btn-wrap" cellpadding="0" cellspacing="0" border="0" style="width:100%;">
          <tr>
            <td align="center" bgcolor="#4338CA" style="background-color:#4338CA;border-radius:8px;">
              <a href="{{ config('app.url') }}invoice/add" class="btn" target="_blank" style="display:block;padding:16px 40px;font-size:16px;line-height:20px;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:8px;">Create Invoice Now →</a>
            </td>
          </tr>
        </table>
      </td>
    </tr>

    <!-- 3 simple steps -->
    <tr>
      <td class="px" style="padding:28px 40px 4px 40px;">
        <p style="margin:0 0 14px 0;font-size:16px;line-height:22px;font-weight:bold;color:#111827;">It's just 3 steps</p>

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          <tr>
            <td width="36" valign="top" style="padding:0 12px 14px 0;">
              <div style="width:28px;height:28px;line-height:28px;border-radius:14px;background-color:#EEF2FF;color:#4338CA;font-size:14px;font-weight:bold;text-align:center;">1</div>
            </td>
            <td valign="top" class="step-text" style="padding:3px 0 14px 0;font-size:15px;line-height:22px;color:#374151;">
              <strong style="color:#111827;">Add your client</strong> – name and GSTIN (optional).
            </td>
          </tr>
          <tr>
            <td width="36" valign="top" style="padding:0 12px 14px 0;">
              <div style="width:28px;height:28px;line-height:28px;border-radius:14px;background-color:#EEF2FF;color:#4338CA;font-size:14px;font-weight:bold;text-align:center;">2</div>
            </td>
            <td valign="top" class="step-text" style="padding:3px 0 14px 0;font-size:15px;line-height:22px;color:#374151;">
              <strong style="color:#111827;">List your items</strong> – GST is calculated automatically.
            </td>
          </tr>
          <tr>
            <td width="36" valign="top" style="padding:0 12px 0 0;">
              <div style="width:28px;height:28px;line-height:28px;border-radius:14px;background-color:#EEF2FF;color:#4338CA;font-size:14px;font-weight:bold;text-align:center;">3</div>
            </td>
            <td valign="top" class="step-text" style="padding:3px 0 0 0;font-size:15px;line-height:22px;color:#374151;">
              <strong style="color:#111827;">Send it</strong> – share the PDF on WhatsApp or email in one tap.
            </td>
          </tr>
        </table>
      </td>
    </tr>

    <!-- Benefits (2 columns on desktop, stacks on mobile) -->
    <tr>
      <td class="px" style="padding:28px 34px 0 34px;font-size:0;line-height:0;text-align:center;">
        <!--[if mso]><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td width="50%" valign="top"><![endif]-->
        <div class="col" style="display:inline-block;width:100%;max-width:266px;vertical-align:top;">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr><td style="padding:0 6px 12px 6px;">
              <div style="background-color:#F9FAFB;border:1px solid #EEF2FF;border-radius:8px;padding:16px;text-align:left;">
                <div style="font-size:20px;line-height:26px;margin-bottom:6px;">⚡</div>
                <p style="margin:0 0 3px 0;font-size:14px;line-height:20px;font-weight:bold;color:#111827;">Ready in 2 Minutes</p>
                <p style="margin:0;font-size:13px;line-height:19px;color:#6B7280;">No learning curve, no setup hassle.</p>
              </div>
            </td></tr>
          </table>
        </div>
        <!--[if mso]></td><td width="50%" valign="top"><![endif]-->
        <div class="col" style="display:inline-block;width:100%;max-width:266px;vertical-align:top;">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr><td style="padding:0 6px 12px 6px;">
              <div style="background-color:#F9FAFB;border:1px solid #EEF2FF;border-radius:8px;padding:16px;text-align:left;">
                <div style="font-size:20px;line-height:26px;margin-bottom:6px;">🧾</div>
                <p style="margin:0 0 3px 0;font-size:14px;line-height:20px;font-weight:bold;color:#111827;">Auto GST Calculated</p>
                <p style="margin:0;font-size:13px;line-height:19px;color:#6B7280;">Tax fields fill themselves, no manual math.</p>
              </div>
            </td></tr>
          </table>
        </div>
        <!--[if mso]></td></tr><tr><td width="50%" valign="top"><![endif]-->
        <div class="col" style="display:inline-block;width:100%;max-width:266px;vertical-align:top;">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr><td style="padding:0 6px 12px 6px;">
              <div style="background-color:#F9FAFB;border:1px solid #EEF2FF;border-radius:8px;padding:16px;text-align:left;">
                <div style="font-size:20px;line-height:26px;margin-bottom:6px;">📄</div>
                <p style="margin:0 0 3px 0;font-size:14px;line-height:20px;font-weight:bold;color:#111827;">Instant PDF &amp; Share</p>
                <p style="margin:0;font-size:13px;line-height:19px;color:#6B7280;">Download or send via WhatsApp/email directly.</p>
              </div>
            </td></tr>
          </table>
        </div>
        <!--[if mso]></td><td width="50%" valign="top"><![endif]-->
        <div class="col" style="display:inline-block;width:100%;max-width:266px;vertical-align:top;">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr><td style="padding:0 6px 12px 6px;">
              <div style="background-color:#F9FAFB;border:1px solid #EEF2FF;border-radius:8px;padding:16px;text-align:left;">
                <div style="font-size:20px;line-height:26px;margin-bottom:6px;">💳</div>
                <p style="margin:0 0 3px 0;font-size:14px;line-height:20px;font-weight:bold;color:#111827;">Get Paid Faster</p>
                <p style="margin:0;font-size:13px;line-height:19px;color:#6B7280;">Track dues and send reminders automatically.</p>
              </div>
            </td></tr>
          </table>
        </div>
        <!--[if mso]></td></tr></table><![endif]-->
      </td>
    </tr>

    <!-- Second CTA -->
    <tr>
      <td class="px" align="center" style="padding:20px 40px 8px 40px;">
        <table role="presentation" class="btn-wrap" cellpadding="0" cellspacing="0" border="0" style="width:100%;">
          <tr>
            <td align="center" bgcolor="#4338CA" style="background-color:#4338CA;border-radius:8px;">
              <a href="{{ config('app.url') }}invoice/add" class="btn" target="_blank" style="display:block;padding:16px 40px;font-size:16px;line-height:20px;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:8px;">Create Invoice Now →</a>
            </td>
          </tr>
        </table>
        <p style="margin:12px 0 0 0;font-size:12px;line-height:18px;color:#9CA3AF;">Free to start. No credit card needed.</p>
      </td>
    </tr>

    <!-- Help note -->
    <tr>
      <td class="px" style="padding:24px 40px 36px 40px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#EEF2FF;border-radius:8px;">
          <tr>
            <td style="padding:16px 20px;">
              <p style="margin:0;font-size:13px;line-height:20px;color:#3730A3;">💬 Stuck on something? Just reply to this email – we'll help you get your first invoice out today.</p>
            </td>
          </tr>
        </table>
      </td>
    </tr>

    <!-- Footer -->
    <tr>
      <td class="px" style="padding:24px 40px;border-top:1px solid #E5E7EB;background-color:#FAFAFA;">
        <p style="margin:0;font-size:12px;line-height:18px;color:#9CA3AF;">You're receiving this because you signed up on InvoiceZy.</p>
        <p style="margin:6px 0 0 0;font-size:12px;line-height:18px;"><a href="{{ $unsubscribeUrl ?? '#' }}" style="color:#9CA3AF;text-decoration:underline;">Unsubscribe</a></p>
      </td>
    </tr>

  </table>
  <!--[if mso]></td></tr></table><![endif]-->

</td>
</tr>
</table>
</body>
</html>
