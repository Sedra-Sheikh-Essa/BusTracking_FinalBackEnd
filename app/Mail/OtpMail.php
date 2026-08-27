<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public int $otp;

    public function __construct(int $otp)
    {
        $this->otp = $otp;
    }

    public function build(): self
    {
        return $this->subject('رمز التحقق الخاص بك - الباص الذكي')
                    ->html($this->generateHtml());
    }

private function generateHtml(): string
{
    $digits = str_split((string) $this->otp);
    $digitCells = '';
    foreach ($digits as $d) {
        $digitCells .= '
        <td style="padding: 0 4px; width: auto;">
            <div style="
                background: #f2faf6;
                border-radius: 16px;
                border: 1.5px solid #c6e6d6;
                text-align: center;
                font-size: 28px;
                font-weight: 800;
                color: #0f4c2d;
                font-family: monospace;
                padding: 12px 0;
                min-width: 48px;
            ">' . htmlspecialchars($d) . '</div>
        </td>';
    }

    return '
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>رمز التحقق - الباص الذكي</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            background: #ebf9f2;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            direction: rtl;
        }
        /* Responsive table container */
        .responsive-table {
            width: 100%;
            background: #ebf9f2;
            padding: 20px 12px;
        }
        /* Card takes full width with small margins */
        .card {
            width: 100%;
            max-width: 540px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(25,172,99,0.12);
            border: 1px solid rgba(25,172,99,0.1);
        }
        /* For very small screens, adjust digits */
        @media (max-width: 540px) {
            .digit-cell div {
                font-size: 22px !important;
                padding: 8px 0 !important;
                min-width: 38px !important;
            }
            .header-icon {
                width: 56px !important;
                height: 56px !important;
                font-size: 26px !important;
            }
            .main-padding {
                padding: 20px 16px !important;
            }
            .otp-title {
                font-size: 22px !important;
            }
        }
        @media (max-width: 440px) {
            .digit-cell div {
                font-size: 18px !important;
                padding: 6px 0 !important;
                min-width: 32px !important;
            }
            .digit-cell {
                padding: 0 2px !important;
            }
        }
        /* Prevent line break of digits row */
        .digits-row {
            white-space: nowrap;
        }
        .digits-row table {
            width: auto;
            margin: 0 auto;
            border-collapse: collapse;
        }
        .digits-row td {
            white-space: normal;
        }
    </style>
</head>
<body>
    <table class="responsive-table" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td align="center">
                <!-- Card takes full available width up to max-width -->
                <div class="card">
                    <!-- Header -->
                    <div style="background: linear-gradient(125deg, #19AC63, #0b8043); padding: 24px 20px 20px; text-align: center;">
                        <div class="header-icon" style="width: 70px; height: 70px; background: rgba(255,255,255,0.2); border-radius: 24px; display: inline-flex; align-items: center; justify-content: center; font-size: 34px;">🚌</div>
                        <h1 style="margin: 12px 0 0; color: #fff; font-size: 26px; font-weight: 800;">رمز التحقق</h1>
                        <p style="margin: 8px 0 0; color: rgba(255,255,255,0.85); font-size: 15px;">لإتمام تسجيل حسابك</p>
                    </div>
<!-- Body -->
                    <div class="main-padding" style="padding: 28px 24px 24px; text-align: center;">
                        <p style="margin: 0 0 18px; color: #2d4a3e; font-size: 15px; line-height: 1.6;">
                            مرحباً! استخدم الرمز التالي لإكمال التحقق.<br>
                            الرمز صالح لمدة <strong style="color: #19AC63;">5 دقائق</strong> فقط.
                        </p>

                        <!-- Box containing icon and digits -->
                        <div style="background: #f6fef9; border-radius: 28px; padding: 20px 12px 18px; border: 1px solid #dcf5e8;">
                            <!-- Key icon centered -->
                            <div style="width: 56px; height: 56px; background: #19AC63; border-radius: 20px; display: inline-flex; align-items: center; justify-content: center; font-size: 30px; margin-bottom: 12px;">🔑</div>
                            <div style="font-size: 13px; color: #19AC63; font-weight: 600; margin-bottom: 16px; letter-spacing: 1px;">رمز التحقق المؤقت</div>

                            <!-- Digits row (guaranteed to be inline) -->
                            <div class="digits-row" style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
                                <table align="center" cellpadding="0" cellspacing="0" style="margin: 0 auto; white-space: nowrap;">
                                    <tr class="digits-row">
                                        ' . $digitCells . '
                                    </tr>
                                </table>
                            </div>

                            <p style="margin: 18px 0 0; font-size: 12px; color: #5b8c74;">أدخل هذا الرمز في التطبيق لإكمال التسجيل</p>
                        </div>

                        <!-- Timer -->
                        <div style="display: inline-flex; align-items: center; gap: 6px; background: #fff6e0; border-radius: 40px; padding: 8px 20px; margin: 22px auto 0; border: 1px solid #ffe0a3;">
                            <span style="font-size: 14px;">⏱️</span>
                            <span style="color: #aa6e1b; font-size: 13px; font-weight: 600;">ينتهي خلال 5 دقائق</span>
                        </div>

                        <div style="height: 1px; background: linear-gradient(90deg, transparent, #cceedd, transparent); margin: 24px 0 20px;"></div>

                        <!-- Security warning -->
                        <div style="background: #fef6ea; border-radius: 18px; border-right: 4px solid #f59e0b; padding: 12px 16px; text-align: center;">
                            <p style="margin: 0; font-size: 12px; line-height: 1.5; color: #a16200;">
                                🔒 <strong>تنبيه أمني:</strong> إذا لم تطلب هذا الرمز، تجاهل الرسالة ولا تشاركه مع أحد.
                            </p>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div style="background: #fafefb; border-top: 1px solid #e2f0e8; padding: 16px 20px; text-align: center;">
                        <p style="margin: 0; font-size: 11px; color: #8aa69b;">
                            هذا البريد أرسل تلقائياً، يرجى عدم الرد عليه.<br>
                            <span style="color: #19AC63; font-weight: 700;">فريق الباص الذكي – حمص</span>
                        </p>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>';
}
}
