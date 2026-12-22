<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

abstract class SettingsRequest extends FormRequest
{
    public function messages(): array
    {
        return [
            'required' => 'Isi :attribute.',
            'present' => 'Tentukan :attribute.',
            'string' => 'Gunakan teks untuk :attribute.',
            'email' => 'Format email belum sesuai.',
            'max' => 'Gunakan paling banyak :max karakter untuk :attribute.',
            'in' => 'Pilihan :attribute tidak tersedia.',
            'boolean' => 'Pilihan :attribute tidak sesuai.',
            'integer' => 'Pilihan :attribute tidak sesuai.',
            'exists' => 'Cabang yang dipilih tidak tersedia.',
            'branch_id.prohibited_if' => 'Pilih satu cabang atau akses seluruh cabang.',
            'email.unique' => 'Email sudah dipakai oleh akun lain.',
            'password.min' => 'Gunakan minimal :min karakter untuk kata sandi.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sama.',
            'code.regex' => 'Gunakan hanya huruf A–Z, angka, titik, garis bawah, atau tanda hubung untuk kode cabang.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama', 'email' => 'email', 'role' => 'peran',
            'branch_id' => 'cabang', 'all_branches' => 'akses seluruh cabang',
            'password' => 'kata sandi', 'is_active' => 'status akun',
            'code' => 'kode cabang', 'q' => 'pencarian', 'status' => 'status',
        ];
    }
}
