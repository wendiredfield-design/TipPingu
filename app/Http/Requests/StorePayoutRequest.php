<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePayoutRequest extends FormRequest
{
    public function rules(): array
    {
        $minPayout = (int) config('donation.min_payout', 50_000);
        $banks = array_keys(config('donation.banks', []));

        return [
            'amount' => ['required', 'integer', "min:{$minPayout}", 'max:100000000'],
            'bank_code' => ['required', 'string', Rule::in($banks)],
            'account_number' => ['required', 'string', 'regex:/^\d{8,20}$/'],
            'account_holder' => ['required', 'string', 'min:3', 'max:100'],
        ];
    }
}
