<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>Welcome to e-Tugon – Your Barangay Portal Account</title>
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
                                Barangay Personnel Account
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

                <p style="margin: 0 0 14px 0; font-size: 14px; color: #1e293b; line-height: 1.6;">
                    Your Barangay Dahican e-Tugon portal account has been created with the following assigned role:
                </p>

                <div style="margin: 0 0 18px 0;">
                    <span style="display:inline-block; background-color:#3F6AAE; color:#ffffff; font-size:12px; font-weight:700; padding:5px 12px; border-radius:9999px; letter-spacing:0.3px;">
                        {{ $roleName }}
                    </span>
                </div>

                <div style="margin: 0 0 22px 0; padding: 16px 18px; border: 2px solid #3F6AAE; border-radius: 10px; background-color: #f8fafc;">
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: #64748b; margin-bottom: 10px;">
                        Your Login Credentials
                    </div>
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; color: #1e293b;">
                        <tr>
                            <td style="padding: 4px 0; color: #475569; width: 135px;">Login Email:</td>
                            <td style="padding: 4px 0; font-weight: 700; color: #1A2F65; word-break: break-all;">{{ $userEmail }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 4px 0; color: #475569;">Temporary Password:</td>
                            <td style="padding: 4px 0;">
                                <span style="font-family: monospace; font-size: 15px; font-weight: 700; color: #1A2F65; background-color: #e2e8f0; padding: 2px 8px; border-radius: 4px;">{{ $defaultPassword }}</span>
                            </td>
                        </tr>
                    </table>
                </div>

                <div style="margin: 0 0 22px 0; text-align: center;">
                    <a href="{{ route('login') }}"
                       style="display: inline-block; background-color: #1A2F65; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; padding: 12px 24px; border-radius: 8px; border-bottom: 3px solid #EAA635;">
                        Log In to e-Tugon
                    </a>
                </div>

                <p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.6;">
                    For your security, please update your password in <strong>Account Profile</strong> right after logging in.
                </p>
            </td>
        </tr>

        <!-- Footer -->
        <tr>
            <td style="padding: 16px 24px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; line-height: 1.5;">
                If you believe this invitation was sent in error, please contact Barangay Dahican Hall immediately.
            </td>
        </tr>
    </table>
</body>
</html>
