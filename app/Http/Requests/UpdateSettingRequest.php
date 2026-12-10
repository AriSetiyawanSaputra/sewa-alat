<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama_toko' => ['required', 'string', 'max:120'],
            'tagline_toko' => ['nullable', 'string', 'max:200'],
            'alamat_gudang' => ['nullable', 'string', 'max:500'],
            'no_whatsapp' => ['nullable', 'string', 'max:30'],
            'jam_operasional' => ['nullable', 'string', 'max:120'],
            'nama_bank' => ['nullable', 'string', 'max:80'],
            'nomor_rekening' => ['nullable', 'string', 'max:60'],
            'atas_nama_rekening' => ['nullable', 'string', 'max:120'],
            'max_active_rentals' => ['required', 'integer', 'min:1', 'max:50'],
            'require_kyc_for_rental' => ['sometimes', 'boolean'],
            'footer_struk' => ['nullable', 'string', 'max:500'],
            'logo_toko' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_logo' => ['sometimes', 'boolean'],
            'hapus_qris' => ['sometimes', 'boolean'],
        ];
    }
}
