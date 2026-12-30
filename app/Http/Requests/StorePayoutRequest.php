<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePayoutRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $creator = $this->user()?->creator;
        if (! $creator) {
            return;
        }

        $merge = [];
        if (! $this->filled('bank_code') && ! empty($creator->default_bank_code)) {
            $merge['bank_code'] = $creator->default_bank_code;
        }
        if (! $this->filled('account_number') && ! empty($creator->default_account_number)) {
            $merge['account_number'] = $creator->default_account_number;
        }
        if (! $this->filled('account_holder') && ! empty($creator->default_account_holder)) {
            $merge['account_holder'] = $creator->default_account_holder;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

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
