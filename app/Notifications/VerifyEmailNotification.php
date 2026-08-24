<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends Notification
{
    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );

        return (new MailMessage)
            ->subject('Verifikasi Email - LibraSix')
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line('Klik tombol di bawah untuk verifikasi email Anda:')
            ->action('Verifikasi Email', $verificationUrl)
            ->line('Link berlaku 60 menit.')
            ->line('Jika Anda tidak mendaftar, abaikan email ini.');
    }
}
