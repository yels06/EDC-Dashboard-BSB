<?php

namespace App\Services\Imports;

interface ImportSource
{
    /**
     * Setiap sumber memetakan kolomnya ke nama baku sebelum validasi relasi.
     *
     * @return iterable<array{sheet: string, row: int, data?: array, errors?: array<string, string>, branch_code?: ?string, bank_workbook?: bool, header_error?: bool}>
     */
    public function rows(): iterable;
}
