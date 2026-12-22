<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PeriodRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Pusatkan periode awal pada dua hari data sintetis AD02.
        $this->mergeIfMissing(['start' => '2026-12-18', 'end' => '2026-12-19']);
    }

    public function rules(): array
    {
        return [
            'start' => ['required', 'date_format:Y-m-d'],
            'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start'],
            'branch' => ['nullable', 'string', 'max:32'],
            'channel' => ['nullable', 'in:ON US,OFF US,MINI ATM'],
            'q' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'end.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
            'required' => 'Isi tanggal awal dan tanggal akhir.',
            'date_format' => 'Gunakan tanggal yang valid.',
            'channel.in' => 'Kanal yang dipilih tidak tersedia.',
            'q.max' => 'Gunakan paling banyak 80 karakter untuk pencarian.',
        ];
    }
}
