<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isPetugas());
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        foreach (['nomor_seri', 'kode_rak'] as $field) {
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
        return [
            'nomor_seri' => ['nullable', 'string', 'max:100'],
            'lokasi_gudang' => ['required', 'string', 'max:100'],
            'kode_rak' => ['nullable', 'string', 'max:30'],
            'status_unit' => ['required', Rule::in(['tersedia', 'dipinjam', 'rusak', 'hilang', 'perawatan'])],
            'kondisi_fisik' => ['required', Rule::in(['baik', 'rusak ringan', 'rusak berat'])],
            'foto_awal' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
