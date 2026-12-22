<?php

namespace App\Http\Requests;

use App\Services\AuditLog;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Masukkan alamat email.',
            'email.*' => 'Format alamat email belum sesuai.',
            'password.required' => 'Masukkan kata sandi.',
            'password.*' => 'Format kata sandi belum sesuai.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        AuditLog::record('auth.login', null, result: 'failed');

        parent::failedValidation($validator);
    }
}
