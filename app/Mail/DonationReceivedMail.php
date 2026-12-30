<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Donation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DonationReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Donation $donation) {}

    public function envelope(): Envelope
    {
        $amount = number_format((float) $this->donation->requested_amount, 0, ',', '.');

        return new Envelope(
            subject: "Donasi Masuk Rp{$amount} dari {$this->donation->donor_name} — TipPingu",
        );
    }

    public function content(): Content
    {
        $donor = e((string) $this->donation->donor_name);
        $amount = number_format((float) $this->donation->requested_amount, 0, ',', '.');
        $net = number_format((float) $this->donation->net_amount, 0, ',', '.');
        $message = e((string) ($this->donation->message ?: '-'));
        $type = e(strtoupper((string) ($this->donation->media_type ?: 'text')));

        return new Content(
            htmlString: "
                <div style=\"background:#080808;color:#F5F5F5;font-family:Arial,sans-serif;padding:28px;border-radius:12px;border:1px solid #383838;\">
                    <h2 style=\"color:#22C55E;margin-top:0;\">Donasi Baru Masuk!</h2>
                    <p style=\"color:#D4D4D4;line-height:1.6;\"><strong>{$donor}</strong> baru saja mengirim dukungan <strong>Rp{$amount}</strong> (bersih Rp{$net}) • Tipe: {$type}.</p>
                    <p style=\"color:#F5F5F5;background:#151515;padding:12px;border-radius:8px;border:1px solid #383838;\">\"{$message}\"</p>
                </div>
            ",
        );
    }
}
