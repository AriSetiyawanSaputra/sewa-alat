<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApprovePenyewaanRequest extends FormRequest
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
            'unit_ids' => ['present', 'array'],
            'unit_ids.*' => ['required', 'integer', 'distinct', Rule::exists('unit_barang', 'id_unit')->whereNull('deleted_at')],
            'status_pembayaran' => ['required', Rule::in(['belum_bayar', 'lunas'])],
            'jenis_jaminan' => ['nullable', 'string', Rule::in(['tanpa_jaminan', 'ktp_sim', 'deposit_uang'])],
            'nominal_deposit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'inspeksi' => ['nullable', 'array'],
            'inspeksi.*.id_unit' => ['required', 'integer'],
            'inspeksi.*.checklist' => ['nullable', 'array'],
            'inspeksi.*.checklist.*.item' => ['required', 'string', 'max:120'],
            'inspeksi.*.checklist.*.ada' => ['required', 'boolean'],
            'inspeksi.*.kondisi' => ['nullable', 'string', 'max:50'],
            'inspeksi.*.catatan' => ['nullable', 'string', 'max:500'],
            'inspeksi.*.foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
