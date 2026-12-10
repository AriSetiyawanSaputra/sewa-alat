<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaintenanceLogRequest extends FormRequest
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
            'unit_barang_id' => ['required', 'integer', Rule::exists('unit_barang', 'id_unit')->whereNull('deleted_at')],
            'tanggal_masuk' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_masuk'],
            'jenis_kerusakan' => ['required', 'string', 'min:3', 'max:255'],
            'vendor' => ['nullable', 'string', 'max:150'],
            'biaya' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'status' => ['nullable', 'string', Rule::in(['dijadwalkan', 'dalam_servis', 'selesai'])],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
