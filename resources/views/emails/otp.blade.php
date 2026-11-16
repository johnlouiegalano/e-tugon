<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>e-Tugon Verification Code (6-Digit OTP)</title>
</head>
<body style="margin: 0; padding: 16px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 520px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; border-collapse: separate; background-color: #ffffff;">
        <!-- Header -->
        <tr>
            <td style="background-color: #1A2F65; border-bottom: 4px solid #EAA635; padding: 20px 24px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="vertical-align: middle;">
                            <span style="display:inline-block; background-color:#3F6AAE; color:#ffffff; font-weight:700; font-size:14px; padding:6px 12px; border-radius:6px; border:1px solid #EAA635; vertical-align:middle; margin-right:12px;">e-Tugon</span>
                        </td>
                        <td style="vertical-align: middle;">
                            <div style="font-size: 17px; font-weight: 700; color: #ffffff; line-height: 1.25; margin: 0;">
                                Resident Verification
                            </div>
                            <div style="font-size: 12px; color: #cbd5e1; line-height: 1.4; margin-top: 2px;">
                                Barangay Dahican, City of Mati
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Body -->
        <tr>
            <td style="padding: 28px 24px; background-color: #ffffff; color: #1e293b;">
                <p style="margin: 0 0 12px 0; font-size: 15px; font-weight: 600; color: #1e293b; line-height: 1.5;">
                    Hello {{ $userName }},
                </p>

                <p style="margin: 0; font-size: 14px; color: #1e293b; line-height: 1.6;">
                    Enter this 6-digit verification code to confirm your e-Tugon resident account:
                </p>

                <div style="margin: 20px 0; padding: 18px; text-align: center; border: 2px solid #3F6AAE; border-radius: 10px; background-color: #f8fafc;">
                    <span style="font-family: monospace; font-size: 32px; font-weight: 700; letter-spacing: 8px; padding-left: 8px; color: #1A2F65;">{{ $otpCode }}</span>
                </div>

                <p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.6;">
                    This code expires in 10 minutes. Once verified, Barangay Dahican Staff will review your uploaded Purok Clearance Certificate.
                </p>
            </td>
        </tr>

        <!-- Footer -->
        <tr>
            <td style="padding: 16px 24px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; line-height: 1.5;">
                If you did not register an account on e-Tugon, you can safely ignore this email.
            </td>
        </tr>
    </table>
</body>
</html>
