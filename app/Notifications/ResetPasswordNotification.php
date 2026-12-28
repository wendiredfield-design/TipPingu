<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $expireMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);
        $resetUrl = url('/reset-password/'.$this->token.'?email='.urlencode((string) $notifiable->getEmailForPasswordReset()));

        return (new MailMessage)
            ->subject('Reset Password Akun Supportku')
            ->greeting('Halo, '.($notifiable->name ?? 'Pengguna Supportku').'!')
            ->line('Kami menerima permintaan untuk mereset password akun Supportku Anda.')
            ->action('Reset Password Sekarang', $resetUrl)
            ->line("Tautan reset password ini akan kedaluwarsa dalam {$expireMinutes} menit dan hanya dapat digunakan satu kali.")
            ->line('Jika Anda tidak meminta reset password, abaikan email ini. Password akun Anda tetap aman dan tidak akan berubah.')
            ->salutation('Salam hormat, Tim Supportku');
    }
}
