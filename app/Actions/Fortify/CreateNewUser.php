<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $normalizedInput = [
            ...$input,
            'nik_identitas' => $this->nullIfBlank($input['nik_identitas'] ?? null),
            'no_hp' => $this->nullIfBlank($input['no_hp'] ?? null),
            'alamat' => $this->nullIfBlank($input['alamat'] ?? null),
        ];

        Validator::make($normalizedInput, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name' => $normalizedInput['name'],
            'email' => $normalizedInput['email'],
            'nik_identitas' => $normalizedInput['nik_identitas'],
            'password' => $normalizedInput['password'],
            'role' => 'penyewa',
            'no_hp' => $normalizedInput['no_hp'],
            'alamat' => $normalizedInput['alamat'],
            'is_active' => true,
        ]);
    }

    private function nullIfBlank(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
