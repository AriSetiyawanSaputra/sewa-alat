<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadBuktiBayarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPenyewa() === true && $this->user()?->is_active === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'bukti_bayar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'metode_pembayaran' => ['nullable', 'string', Rule::in(['tunai', 'transfer', 'qris'])],
        ];
    }
}
