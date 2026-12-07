<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportStikerQrRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isPetugas());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'unit_ids' => ['required', 'array', 'min:1'],
            'unit_ids.*' => ['required', 'integer', Rule::exists('unit_barang', 'id_unit')->whereNull('deleted_at')],
            'ukuran' => ['required', 'string', Rule::in(['50x25', '30x15', '20x50'])],
            'mode' => ['nullable', 'string', Rule::in(['stream', 'download'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'unit_ids.required' => 'Pilih minimal satu unit fisik untuk mencetak stiker QR.',
            'unit_ids.min' => 'Pilih minimal satu unit fisik untuk mencetak stiker QR.',
            'ukuran.in' => 'Ukuran stiker harus salah satu dari 50x25, 30x15, atau 20x50 mm.',
        ];
    }
}
