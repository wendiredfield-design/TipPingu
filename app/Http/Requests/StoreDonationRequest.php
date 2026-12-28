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

        return [
            'username' => ['required', 'string', 'exists:creators,username'],
            'donor_name' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'integer', 'min:'.(int) ($creator?->min_amount ?? 1), 'max:10000000'],
            'message' => ['nullable', 'string', 'max:'.($creator?->max_message_length ?? 200)],
        ];
    }
}
