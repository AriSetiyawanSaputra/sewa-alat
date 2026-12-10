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
        $hasMultiCart = (is_array($this->input('items')) && count($this->input('items')) > 0)
            || (is_array($this->input('pakets')) && count($this->input('pakets')) > 0);

        return [
            'id_barang' => [$hasMultiCart ? 'nullable' : 'required', 'integer', Rule::exists('barang', 'id_barang')],
            'jumlah_sewa' => [$hasMultiCart ? 'nullable' : 'required', 'integer', 'min:1', 'max:100'],
            'items' => ['nullable', 'array'],
            'items.*.barang_id' => ['required', 'integer', Rule::exists('barang', 'id_barang')],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100'],
            'pakets' => ['nullable', 'array'],
            'pakets.*.paket_bundling_id' => ['required', 'integer', Rule::exists('paket_bundling', 'id_paket')],
            'pakets.*.jumlah' => ['required', 'integer', 'min:1', 'max:50'],
            'tgl_sewa' => ['required', 'date'],
            'tgl_kembali_rencana' => ['required', 'date', 'after_or_equal:tgl_sewa'],
            'metode_pembayaran' => ['nullable', 'string', Rule::in(['tunai', 'transfer', 'qris'])],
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
