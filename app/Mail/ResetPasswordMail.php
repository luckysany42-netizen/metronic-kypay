<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $otpCode;
    public string $resetUrl;
    public string $userName;

    public function __construct(string $otpCode, string $resetUrl, string $userName)
    {
        $this->otpCode  = $otpCode;
        $this->resetUrl = $resetUrl;
        $this->userName = $userName;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode OTP Reset Password: ' . $this->otpCode . ' - ' . config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reset_password',
            with: [
                'otpCode'  => $this->otpCode,
                'resetUrl' => $this->resetUrl,
                'userName' => $this->userName,
            ],
        );
    }
}