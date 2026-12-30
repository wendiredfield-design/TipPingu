<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\PayoutRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PayoutNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PayoutRequest $payout) {}

    public function envelope(): Envelope
    {
        $isPaid = $this->payout->status->value === 'paid';

        return new Envelope(
            subject: $isPaid
                ? 'Konfirmasi Penarikan Otomatis TipPingu — Berhasil'
                : 'Konfirmasi Pengajuan Penarikan TipPingu',
        );
    }

    public function content(): Content
    {
        $amount = number_format((float) $this->payout->amount, 0, ',', '.');
        $fee = number_format((float) $this->payout->admin_fee, 0, ',', '.');
        $bank = e(strtoupper((string) $this->payout->bank_code));
        $last4 = e(substr((string) $this->payout->account_number, -4));
        $status = e(strtoupper($this->payout->status->value));
        $ref = e((string) ($this->payout->transfer_reference ?? '-'));

        return new Content(
            htmlString: "
                <div style=\"background:#080808;color:#F5F5F5;font-family:Arial,sans-serif;padding:28px;border-radius:12px;border:1px solid #383838;\">
                    <h2 style=\"color:#E32636;margin-top:0;\">Status Penarikan: {$status}</h2>
                    <p style=\"color:#D4D4D4;line-height:1.6;\">Penarikan dana sebesar <strong>Rp{$amount}</strong> (biaya admin Rp{$fee}) ke {$bank} ••••{$last4} telah tercatat.</p>
                    <p style=\"color:#A0A0A0;font-size:13px;\">Referensi: <strong>{$ref}</strong></p>
                </div>
            ",
        );
    }
}
