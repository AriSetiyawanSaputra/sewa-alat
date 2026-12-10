<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePengembalianRequest extends FormRequest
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
            'tgl_kembali' => ['required', 'date'],
            'status_denda' => ['nullable', Rule::in(['belum_lunas', 'lunas'])],
            'status_pembayaran' => ['nullable', Rule::in(['belum_bayar', 'lunas'])],
            'status_deposit' => ['nullable', Rule::in(['ditahan', 'dikembalikan', 'dipotong_denda'])],
            'denda_kerusakan' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'keterangan_denda_kerusakan' => ['nullable', 'string', 'max:1000'],
            'catatan_pengembalian' => ['nullable', 'string', 'max:1000'],
            'units' => ['present', 'array'],
            'units.*.id_unit' => ['required', 'integer', Rule::exists('unit_barang', 'id_unit')],
            'units.*.kondisi_kembali' => ['required', Rule::in(['baik', 'rusak ringan', 'rusak berat'])],
            'units.*.is_hilang' => ['sometimes', 'boolean'],
            'units.*.catatan_unit' => ['nullable', 'string', 'max:500'],
            'units.*.checklist' => ['nullable', 'array'],
            'units.*.checklist.*.item' => ['required', 'string', 'max:120'],
            'units.*.checklist.*.ada' => ['required', 'boolean'],
            'units.*.foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
