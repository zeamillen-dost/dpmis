<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class VerifyEmailCustom extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $verificationUrl;
    public $isResend;
    public $subjectLine;

    /**
     * Create a new message instance.
     */
    public function __construct($user, $verificationUrl, $isResend = false)
    {
        $this->user = $user;
        $this->verificationUrl = $verificationUrl;
        $this->isResend = $isResend;

        $this->subjectLine = $isResend
            ? 'New Verification Link for Your DPMIS Account'
            : 'Verify Your Email Address';
    }

    public function build()
    {
        return $this->subject($this->subjectLine)
                    ->view('mail.verify-email-custom');
    }
}