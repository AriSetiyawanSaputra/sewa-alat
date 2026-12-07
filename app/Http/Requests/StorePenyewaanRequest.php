<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePenyewaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isPenyewa() && $user->is_active;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_barang' => ['required', 'integer', Rule::exists('barang', 'id_barang')],
            'jumlah_sewa' => ['required', 'integer', 'min:1', 'max:100'],
            'tgl_sewa' => ['required', 'date'],
            'tgl_kembali_rencana' => ['required', 'date', 'after_or_equal:tgl_sewa'],
            'keperluan' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tgl_kembali_rencana.after_or_equal' => 'Tanggal kembali rencana harus sama dengan atau setelah tanggal sewa.',
            'keperluan.min' => 'Jelaskan keperluan penyewaan minimal 5 karakter.',
        ];
    }
}
