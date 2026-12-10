<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PetugasLaporanFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPetugas() === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['nullable', 'string', Rule::in(['semua', 'disetujui', 'dikembalikan', 'ditolak'])],
            'status_pembayaran' => ['nullable', 'string', Rule::in(['semua', 'belum_bayar', 'lunas'])],
            'mode' => ['nullable', 'string', Rule::in(['stream', 'download'])],
        ];
    }
}
