<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Creator;
use Illuminate\Foundation\Http\FormRequest;

class StoreDonationRequest extends FormRequest
{
    public function rules(): array
    {
        $creator = Creator::where('username', $this->string('username')->value())->first();
        $minGlobal = (int) config('donation.min_amount_global', 1000);
        $maxGlobal = (int) config('donation.max_amount_global', 10_000_000);
        $minAmount = max($minGlobal, (int) ($creator?->min_amount ?? $minGlobal));

        return [
            'username' => ['required', 'string', 'max:30', 'exists:creators,username'],
            'donor_name' => ['required', 'string', 'min:1', 'max:50'],
            'amount' => ['required', 'integer', "min:{$minAmount}", "max:{$maxGlobal}"],
            'message' => ['nullable', 'string', 'max:'.($creator?->max_message_length ?? 200)],
        ];
    }
}
