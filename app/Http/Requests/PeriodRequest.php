<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeriodRequest extends FormRequest
{
    public const PER_PAGE_OPTIONS = [10, 30, 50];
    public const ACTIVITIES = ['active' => 'Bertransaksi', 'inactive' => 'Tanpa transaksi'];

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
            'activity' => [
                Rule::excludeIf(! $this->routeIs('status-edc')),
                'nullable', 'string', Rule::in(array_keys(self::ACTIVITIES)),
            ],
            'q' => ['nullable', 'string', 'max:80'],
            'per_page' => ['nullable', 'integer', 'in:'.implode(',', self::PER_PAGE_OPTIONS)],
        ];
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? self::PER_PAGE_OPTIONS[0]);
    }

    public function messages(): array
    {
        return [
            'end.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
            'required' => 'Isi tanggal awal dan tanggal akhir.',
            'date_format' => 'Gunakan tanggal yang valid.',
            'channel.in' => 'Kanal yang dipilih tidak tersedia.',
            'activity.*' => 'Pilih aktivitas mesin yang tersedia.',
            'q.max' => 'Gunakan paling banyak 80 karakter untuk pencarian.',
            'per_page.integer' => 'Jumlah baris per halaman harus 10, 30, atau 50.',
            'per_page.in' => 'Jumlah baris per halaman harus 10, 30, atau 50.',
        ];
    }
}
