<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
            'nik_identitas' => $this->nikIdentitasRules($userId),
            'no_hp' => $this->noHpRules(),
            'alamat' => $this->alamatRules(),
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }

    /**
     * Get the validation rules used to validate identity numbers (KTP/SIM/Paspor).
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nikIdentitasRules(?int $userId = null): array
    {
        return [
            'nullable',
            'string',
            'max:30',
            $userId === null
                ? Rule::unique(User::class, 'nik_identitas')
                : Rule::unique(User::class, 'nik_identitas')->ignore($userId),
        ];
    }

    /**
     * Get the validation rules used to validate phone numbers.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function noHpRules(): array
    {
        return ['nullable', 'string', 'max:20'];
    }

    /**
     * Get the validation rules used to validate addresses.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function alamatRules(): array
    {
        return ['nullable', 'string', 'max:1000'];
    }
}
