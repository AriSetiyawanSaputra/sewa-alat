<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyBuktiBayarRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isPetugas() || $user->isAdmin());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'string', Rule::in(['terverifikasi', 'ditolak'])],
            'catatan_verifikasi_bayar' => ['nullable', 'required_if:keputusan,ditolak', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan_verifikasi_bayar.required_if' => 'Alasan penolakan bukti bayar wajib diisi.',
        ];
    }
}
