<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepositRequest extends FormRequest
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
            'jenis_jaminan' => ['required', 'string', Rule::in(['tanpa_jaminan', 'ktp_sim', 'deposit_uang'])],
            'nominal_deposit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'status_deposit' => ['required', 'string', Rule::in(['tidak_ada', 'ditahan', 'dikembalikan', 'dipotong_denda'])],
        ];
    }
}
