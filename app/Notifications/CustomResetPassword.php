<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class CustomResetPassword extends Notification
{
    public $token;

    public function __construct($token)
    {
        $this->token = $token;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

   public function toMail($notifiable)
    {
        $resetUrl = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $body = view('mail.reset-password', [
            'user' => $notifiable,
            'url' => $resetUrl,
        ])->render();

        return (new MailMessage)
            ->subject('Reset Password Notification')
            ->view('mail.app', [ // This is your layout
                'body' => $body,
                'subject' => 'Reset Password Notification',
            ]);
    }

}
