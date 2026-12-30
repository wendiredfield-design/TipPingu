<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Creator;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WelcomeCreatorMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Creator $creator) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Selamat Datang di TipPingu — Akun Kreator Aktif!',
        );
    }

    public function content(): Content
    {
        $name = e($this->creator->display_name);
        $donateUrl = e(url("/u/{$this->creator->username}"));
        $dashUrl = e(url('/dashboard'));

        return new Content(
            htmlString: "
                <div style=\"background:#080808;color:#F5F5F5;font-family:Arial,sans-serif;padding:28px;border-radius:12px;border:1px solid #383838;\">
                    <h2 style=\"color:#E32636;margin-top:0;\">Selamat datang di TipPingu, {$name}!</h2>
                    <p style=\"color:#D4D4D4;line-height:1.6;\">Akun kreator kamu sudah aktif. Kamu bisa langsung mengatur 3 link overlay (Teks, Mediashare, Musik YouTube), foto profil, tarif durasi, dan pencairan otomatis.</p>
                    <p style=\"margin:20px 0;\"><a href=\"{$dashUrl}\" style=\"background:#E32636;color:#FFFFFF;padding:10px 18px;text-decoration:none;border-radius:8px;font-weight:bold;\">Buka Dashboard</a></p>
                    <p style=\"color:#A0A0A0;font-size:12px;\">Link donasi publik kamu: <a href=\"{$donateUrl}\" style=\"color:#FF8A93;\">{$donateUrl}</a></p>
                </div>
            ",
        );
    }
}
