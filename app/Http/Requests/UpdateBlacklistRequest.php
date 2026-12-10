<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBlacklistRequest extends FormRequest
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
            'is_blacklisted' => ['required', 'boolean'],
            'blacklist_alasan' => ['nullable', 'required_if:is_blacklisted,true', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'blacklist_alasan.required_if' => 'Alasan pemblokiran / blacklist wajib diisi.',
        ];
    }
}
