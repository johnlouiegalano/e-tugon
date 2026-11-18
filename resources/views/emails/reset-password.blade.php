<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>Reset Your e-Tugon Password</title>
    <style>
        .etugon-reset-btn:hover {
            background-color: #3F6AAE !important;
        }
    </style>
</head>
<body style="margin: 0; padding: 16px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    @php
        $recipientName = filled($user->first_name ?? null) ? $user->first_name : ($user->name ?? 'Resident');
    @endphp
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
                                Password Reset Request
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
                    Hello {{ $recipientName }},
                </p>

                <p style="margin: 0 0 20px 0; font-size: 14px; color: #1e293b; line-height: 1.6;">
                    We received a request to reset the password for your e-Tugon account. Click the button below to choose a new password:
                </p>

                <div style="margin: 0 0 22px 0; text-align: center;">
                    <a href="{{ $resetUrl }}"
                       class="etugon-reset-btn"
                       style="display: inline-block; background-color: #1A2F65; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; padding: 12px 26px; border-radius: 8px; border: 1px solid #3F6AAE; border-bottom: 3px solid #EAA635;">
                        Reset Password
                    </a>
                </div>

                <p style="margin: 0 0 10px 0; font-size: 13px; color: #475569; line-height: 1.6;">
                    This password reset link will expire in <strong style="color: #991834;">{{ $expireMinutes }} {{ \Illuminate\Support\Str::plural('minute', $expireMinutes) }}</strong>.
                </p>

                <p style="margin: 0 0 20px 0; font-size: 13px; color: #475569; line-height: 1.6;">
                    If you did not request a password reset, no further action is needed and your account remains secure.
                </p>

                <!-- Fallback URL -->
                <div style="margin: 0 0 20px 0; padding: 14px 16px; border: 1px solid #e2e8f0; border-left: 3px solid #3F6AAE; border-radius: 8px; background-color: #f8fafc;">
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 6px;">
                        If the button does not open, copy and paste this link into your browser:
                    </div>
                    <div style="font-size: 12px; color: #3F6AAE; line-height: 1.5; word-break: break-all;">
                        <a href="{{ $resetUrl }}" style="color: #3F6AAE; text-decoration: underline; word-break: break-all;">{{ $resetUrl }}</a>
                    </div>
                </div>

                <p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.6;">
                    Regards,<br>
                    <strong style="color: #1A2F65;">e-Tugon • Barangay Dahican, City of Mati</strong>
                </p>
            </td>
        </tr>

        <!-- Footer -->
        <tr>
            <td style="padding: 16px 24px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; line-height: 1.5;">
                e-Tugon • Barangay Dahican, City of Mati — If you did not request a password reset, you can safely ignore this email.
            </td>
        </tr>
    </table>
</body>
</html>
