<?php

namespace App\Http\Requests;

use App\Models\Kategori;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        if (is_string($this->input('kode_kategori'))) {
            $updates['kode_kategori'] = strtoupper(trim($this->input('kode_kategori')));
        }

        if (is_string($this->input('kode_warna'))) {
            $updates['kode_warna'] = strtoupper(trim($this->input('kode_warna')));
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
        /** @var Kategori $kategori */
        $kategori = $this->route('kategori');

        return [
            'kode_kategori' => [
                'required',
                'string',
                'max:10',
                'alpha_num',
                Rule::unique(Kategori::class, 'kode_kategori')->ignore($kategori->id_kategori, 'id_kategori'),
            ],
            'nama_kategori' => ['required', 'string', 'max:100'],
            'kode_warna' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_warna.regex' => 'Kode warna harus menggunakan format Hex 6 digit yang valid (contoh: #2563EB).',
        ];
    }
}
