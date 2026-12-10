<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        foreach (['barcode_pabrik', 'merk_model', 'deskripsi'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $updates[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isBoks = $this->input('tipe_pelabelan') === 'boks';

        return [
            'id_kategori' => ['required', 'integer', Rule::exists('kategori', 'id_kategori')],
            'nama_barang' => ['required', 'string', 'max:150'],
            'barcode_pabrik' => ['nullable', 'string', 'max:50'],
            'merk_model' => ['nullable', 'string', 'max:100'],
            'tipe_pelabelan' => ['required', Rule::in(['unit', 'boks', 'bendera'])],
            'tarif_sewa_harian' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'denda_per_hari' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'stok_total' => $isBoks ? ['required', 'integer', 'min:0'] : ['nullable', 'integer', 'min:0'],
            'stok_tersedia' => $isBoks ? ['required', 'integer', 'min:0', 'lte:stok_total'] : ['nullable', 'integer', 'min:0'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'kelengkapan_standar' => ['nullable', 'array', 'max:30'],
            'kelengkapan_standar.*' => ['required', 'string', 'max:100'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
        ];
    }
}
