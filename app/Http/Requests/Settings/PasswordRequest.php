<?php

namespace App\Http\Requests\Settings;

use Closure;

class PasswordRequest extends SettingsRequest
{
    public function rules(): array
    {
        return [
            'password' => [
                'bail', 'required', 'string', 'min:12', 'confirmed',
                function (string $attribute, string $value, Closure $fail) {
                    // Bcrypt hanya memproses 72 byte pertama.
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Gunakan kata sandi maksimal 72 byte tanpa karakter NUL.');
                    }
                },
            ],
        ];
    }
}
