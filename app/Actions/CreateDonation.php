<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\BlockedWord;
use App\Models\Creator;
use App\Models\Donation;
use App\Services\Payment\PaymentGateway;
use Illuminate\Support\Str;

class CreateDonation
{
    public function __construct(private PaymentGateway $gateway) {}

    public function handle(array $data): Donation
    {
        $creator = Creator::where('username', $data['username'])->firstOrFail();
        $gross = (int) $data['amount'];

        if ($creator->fee_bearer->value === 'donor') {
            $exact = bcdiv((string) $gross, bcsub('1', config('donation.mdr_rate'), 6), 6);
            $gross = (int) $exact + (bccomp($exact, (string) (int) $exact, 6) > 0 ? 1 : 0);
        }

        $words = BlockedWord::whereNull('creator_id')->orWhere('creator_id', $creator->id)->pluck('word');

        $donation = $creator->donations()->create([
            'order_id' => (string) Str::ulid(),
            'donor_name' => $this->clean($data['donor_name'], $words->all()),
            'message' => $this->clean($data['message'] ?? '', $words->all()),
            'gross_amount' => $gross,
            'status' => 'pending',
            'expires_at' => now()->addMinutes(15),
        ]);

        try {
            $charge = $this->gateway->charge($donation->order_id, $gross);
        } catch (\Throwable $e) {
            $donation->update(['status' => 'failed']);
            report($e);
            abort(502, 'Pembayaran sedang bermasalah, coba lagi.');
        }

        $donation->update([
            'midtrans_transaction_id' => $charge['transaction_id'],
            'payment_url_or_qr' => $charge['qr_url'],
        ]);

        return $donation;
    }

    private function clean(string $text, array $words): string
    {
        $text = preg_replace('/(.)\1{4,}/u', '$1$1$1', strip_tags($text));

        foreach ($words as $word) {
            $text = str_ireplace($word, '***', $text);
        }

        return trim($text);
    }
}
