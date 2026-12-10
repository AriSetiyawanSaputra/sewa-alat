<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LaporanFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isAdmin();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tgl_mulai' => ['nullable', 'date'],
            'tgl_selesai' => ['nullable', 'date', 'after_or_equal:tgl_mulai'],
            'lokasi_gudang' => ['nullable', 'string', 'max:100'],
            'id_kategori' => ['nullable', 'integer', Rule::exists('kategori', 'id_kategori')],
            'status_unit' => ['nullable', Rule::in(['tersedia', 'dipinjam', 'rusak', 'hilang', 'perawatan'])],
            'status_denda' => ['nullable', Rule::in(['belum_lunas', 'lunas'])],
            'status' => ['nullable', Rule::in(['dijadwalkan', 'dalam_servis', 'selesai'])],
            'mode' => ['nullable', Rule::in(['stream', 'download'])],
        ];
    }
}
