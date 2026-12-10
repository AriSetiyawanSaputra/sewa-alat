<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitKycRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $hasExistingPhoto = is_string($user?->kyc_foto_path) && $user->kyc_foto_path !== '';

        return [
            'nik_identitas' => [
                'required',
                'string',
                'min:8',
                'max:30',
                Rule::unique('users', 'nik_identitas')->ignore($user?->id),
            ],
            'no_whatsapp' => ['required', 'string', 'min:9', 'max:30'],
            'alamat' => ['required', 'string', 'min:10', 'max:1000'],
            'kyc_foto' => [
                $hasExistingPhoto ? 'nullable' : 'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nik_identitas.required' => 'NIK / nomor kartu identitas wajib diisi.',
            'nik_identitas.unique' => 'NIK / nomor identitas sudah terdaftar pada akun lain.',
            'no_whatsapp.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'alamat.required' => 'Alamat domisili lengkap wajib diisi.',
            'kyc_foto.required' => 'Foto KTP / kartu identitas wajib diunggah.',
        ];
    }
}
