<?php

namespace App\Services\Imports;

class RowNormalizer
{
    // Nilai berasal dari pemetaan sumber, tanpa ketergantungan pada format berkas.
    public function normalize(string $source, string $sheet, array $values, ?array $headers = null): array
    {
        $headers ??= config("imports.headers.$source");
        $data = $errors = [];
        foreach ($headers as $column => $key) {
            $raw = $values[$key] ?? '';
            if (! is_string($raw)) {
                $errors[$column] = 'Tipe sel atau rumus tidak didukung. Isi sebagai teks sesuai format kolom.';
                continue;
            }
            $value = trim($raw, ' ');
            if ($value === '') {
                if (in_array($key, ['effective_until', 'admin_status', 'amount', 'pcode', 'respcode'], true)) {
                    $data[$key] = null;
                } else {
                    $errors[$column] = 'Kolom ini wajib diisi.';
                }
                continue;
            }

            $error = match ($key) {
                'terminal_code' => $this->codeError($value, 48),
                'branch_code' => $this->codeError($value, 32),
                'pcode', 'respcode' => $this->codeError($value, 32),
                'admin_status' => $this->codeError($value, 40),
                'merchant_name' => mb_strlen($value) <= 255 && ! preg_match('/[\x00-\x1f\x7f]|^=/u', $value)
                    ? null : 'Gunakan teks hingga 255 karakter tanpa rumus atau karakter kendali.',
                'effective_from', 'effective_until', 'local_date' => $this->dateError($value, $column),
                'local_time' => preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d$/D', $value)
                    ? null : 'Gunakan jam yang valid dalam format HH:MM:SS.',
                'channel' => strtoupper($value) === $sheet && in_array($sheet, config('imports.sheets.transaksi'), true)
                    ? null : 'Kanal harus sama dengan nama sheet atau kanal CSV yang dipilih.',
                'nominal', 'amount' => preg_match('/^-?\d{1,18}(?:\.\d{1,2})?$/D', $value)
                    ? null : 'Gunakan hingga 18 digit dan dua angka desimal, dengan titik tanpa pemisah ribuan.',
            };
            if ($error !== null) {
                $errors[$column] = $error;
                continue;
            }

            $data[$key] = match ($key) {
                'branch_code' => strtoupper($value),
                'channel' => $sheet,
                'nominal', 'amount' => $this->decimal($value),
                default => $value,
            };
        }
        if (isset($data['effective_from'], $data['effective_until'])
            && $data['effective_until'] < $data['effective_from']) {
            $errors[array_search('effective_until', $headers, true)] = 'Tanggal akhir mendahului tanggal mulai.';
        }

        // Pertahankan cakupan baris walaupun kolom lain gagal divalidasi.
        return $errors ? ['errors' => $errors, 'branch_code' => $data['branch_code'] ?? null] : ['data' => $data];
    }

    private function codeError(string $value, int $max): ?string
    {
        return strlen($value) <= $max && preg_match('/^[A-Za-z0-9._-]+$/D', $value)
            ? null : "Gunakan hingga $max karakter berupa huruf, angka, titik, garis bawah atau tanda hubung.";
    }

    private function dateError(string $value, string $column): ?string
    {
        return preg_match('/^([1-9]\d{3})-(\d{2})-(\d{2})$/D', $value, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            ? null : ($column === 'TGL_AKTIF'
                ? 'Gunakan tanggal aktif yang valid dalam format DD/MM/YYYY atau YYYY-MM-DD.'
                : 'Gunakan tanggal yang valid dalam format YYYY-MM-DD.');
    }

    private function decimal(string $value): string
    {
        // Hindari konversi ke float agar digit signifikan tidak hilang.
        [$whole, $fraction] = array_pad(explode('.', ltrim($value, '-')), 2, '');
        $number = (ltrim($whole, '0') ?: '0').'.'.str_pad($fraction, 2, '0');

        return str_starts_with($value, '-') && $number !== '0.00' ? '-'.$number : $number;
    }
}
