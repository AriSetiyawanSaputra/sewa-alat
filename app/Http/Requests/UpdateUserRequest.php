<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        if (is_string($this->input('email'))) {
            $updates['email'] = Str::lower(trim($this->input('email')));
        }

        foreach (['nik_identitas', 'no_hp', 'alamat', 'password'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $updates[$field] = $trimmed === '' ? null : $trimmed;
            }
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
        /** @var User $targetUser */
        $targetUser = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:100', Rule::unique(User::class, 'email')->ignore($targetUser->id)],
            'nik_identitas' => ['nullable', 'string', 'max:30', Rule::unique(User::class, 'nik_identitas')->ignore($targetUser->id)],
            'password' => ['nullable', 'string', Password::defaults()],
            'role' => ['required', Rule::in(['admin', 'petugas', 'penyewa'])],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
