<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PinResetOtp extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $otp,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Tatap PIN Reset Code',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->renderHtml(),
        );
    }

    private function renderHtml(): string
    {
        return <<<HTML
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
        </head>
        <body style="margin:0;padding:0;background-color:#f4f4f5;font-family:'Inter',Helvetica,Arial,sans-serif;">
            <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f4f5;padding:40px 20px;">
                <tr>
                    <td align="center">
                        <table width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background-color:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,0.05);">
                            <tr>
                                <td style="padding:40px 32px 24px;text-align:center;">
                                    <p style="font-size:24px;font-weight:800;color:#1C1C1E;margin:0 0 8px;">tatap</p>
                                    <p style="font-size:12px;color:#9CA3AF;margin:0 0 32px;">Cashless micro-payments</p>

                                    <p style="font-size:16px;font-weight:600;color:#1C1C1E;margin:0 0 8px;">Your PIN Reset Code</p>
                                    <p style="font-size:13px;color:#6B7280;margin:0 0 24px;">Use the code below to reset your 4-digit PIN.</p>

                                    <div style="background-color:#F2F2F7;border-radius:12px;padding:20px;margin:0 0 24px;">
                                        <p style="font-size:32px;font-weight:800;color:#10B981;letter-spacing:8px;margin:0;">{$this->otp}</p>
                                    </div>

                                    <p style="font-size:12px;color:#9CA3AF;margin:0 0 8px;">This code expires in 10 minutes.</p>
                                    <p style="font-size:12px;color:#9CA3AF;margin:0;">If you didn't request this, you can safely ignore this email.</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>
        HTML;
    }
}
