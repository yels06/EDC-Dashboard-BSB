<?php

namespace App\Services\Reports;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DailyReport
{
    public function download(
        string $format,
        array $filter,
        Collection $daily,
        ?Collection $branches = null,
        ?Collection $machines = null,
        ?Collection $details = null,
        string $type = 'harian'
    ): StreamedResponse {
        $branches ??= collect();
        $machines ??= collect();
        $details ??= collect();

        $prefix = match ($type) {
            'cabang' => 'rekap-cabang',
            'mesin' => 'rekap-mesin',
            'detail' => 'detail-transaksi',
            default => 'rekap-harian',
        };
        $file = $prefix.'-'.$filter['start'].'-'.$filter['end'].'.'.$format;

        if ($format === 'csv') {
            [$columns, $rows] = $this->csvPayload($type, $daily, $branches, $machines, $details);

            return response()->streamDownload(function () use ($columns, $rows) {
                $output = fopen('php://output', 'wb');
                fputcsv($output, $columns, ',', '"', '');
                foreach ($rows as $row) {
                    fputcsv($output, array_map([$this, 'safeCsvCell'], $row), ',', '"', '');
                }
                fclose($output);
            }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return response()->streamDownload(function () use ($daily, $branches, $machines, $details) {
            $book = new Spreadsheet();

            // Sheet 1: Rekap harian (tetap di sheet aktif pertama agar kompatibel dengan tes lama)
            $this->fillSheet(
                $book->getActiveSheet()->setTitle('Rekap harian'),
                ['Tanggal', 'Baris transaksi', 'Nominal (Rp)'],
                $daily->map(fn ($day) => [(string) $day->day, (int) $day->qty, (float) $day->total])->all(),
                [0 => DataType::TYPE_STRING, 1 => DataType::TYPE_NUMERIC, 2 => DataType::TYPE_NUMERIC],
                [24, 20, 24]
            );

            // Sheet 2: Rekap cabang
            $this->fillSheet(
                $book->createSheet()->setTitle('Rekap cabang'),
                ['Kode cabang', 'Cabang', 'Jumlah mesin', 'Bertransaksi', 'Tanpa transaksi', 'Baris transaksi', 'Nominal (Rp)'],
                $branches->map(fn ($row) => [
                    (string) $row->branch_code,
                    (string) $row->branch,
                    (int) $row->population,
                    (int) $row->active,
                    (int) $row->inactive,
                    (int) $row->qty,
                    (float) $row->total,
                ])->all(),
                [
                    0 => DataType::TYPE_STRING,
                    1 => DataType::TYPE_STRING,
                    2 => DataType::TYPE_NUMERIC,
                    3 => DataType::TYPE_NUMERIC,
                    4 => DataType::TYPE_NUMERIC,
                    5 => DataType::TYPE_NUMERIC,
                    6 => DataType::TYPE_NUMERIC,
                ],
                [16, 26, 16, 16, 18, 18, 24]
            );

            // Sheet 3: Rekap mesin
            $this->fillSheet(
                $book->createSheet()->setTitle('Rekap mesin'),
                ['Kode terminal', 'Jenis', 'Merchant', 'Kode cabang', 'Cabang', 'Baris transaksi', 'Nominal (Rp)'],
                $machines->map(fn ($row) => [
                    (string) $row->terminal_code,
                    (string) $row->type,
                    (string) ($row->merchant_name ?? ''),
                    (string) $row->branch_code,
                    (string) $row->branch,
                    (int) $row->qty,
                    (float) $row->total,
                ])->all(),
                [
                    0 => DataType::TYPE_STRING,
                    1 => DataType::TYPE_STRING,
                    2 => DataType::TYPE_STRING,
                    3 => DataType::TYPE_STRING,
                    4 => DataType::TYPE_STRING,
                    5 => DataType::TYPE_NUMERIC,
                    6 => DataType::TYPE_NUMERIC,
                ],
                [18, 14, 30, 14, 24, 18, 24]
            );

            // Sheet 4: Detail transaksi
            $this->fillSheet(
                $book->createSheet()->setTitle('Detail transaksi'),
                ['Tanggal', 'Jam', 'Kode terminal', 'Jenis', 'Merchant', 'Kode cabang', 'Cabang', 'Kanal', 'PCODE', 'RESPCODE', 'Nominal (Rp)'],
                $details->map(fn ($row) => [
                    (string) $row->local_date,
                    $this->formatTime($row->local_time),
                    (string) $row->terminal_code,
                    (string) $row->type,
                    (string) ($row->merchant_name ?? ''),
                    (string) ($row->branch_code ?? ''),
                    (string) $row->branch,
                    (string) $row->channel,
                    $row->pcode !== null ? (string) $row->pcode : '',
                    $row->respcode !== null ? (string) $row->respcode : '',
                    (float) $row->nominal,
                ])->all(),
                [
                    0 => DataType::TYPE_STRING,
                    1 => DataType::TYPE_STRING,
                    2 => DataType::TYPE_STRING,
                    3 => DataType::TYPE_STRING,
                    4 => DataType::TYPE_STRING,
                    5 => DataType::TYPE_STRING,
                    6 => DataType::TYPE_STRING,
                    7 => DataType::TYPE_STRING,
                    8 => DataType::TYPE_STRING,
                    9 => DataType::TYPE_STRING,
                    10 => DataType::TYPE_NUMERIC,
                ],
                [14, 12, 18, 14, 30, 14, 22, 14, 12, 12, 22]
            );

            $book->setActiveSheetIndex(0);
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $file, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function csvPayload(
        string $type,
        Collection $daily,
        Collection $branches,
        Collection $machines,
        Collection $details
    ): array {
        return match ($type) {
            'cabang' => [
                ['Kode cabang', 'Cabang', 'Jumlah mesin', 'Bertransaksi', 'Tanpa transaksi', 'Baris transaksi', 'Nominal (Rp)'],
                $branches->map(fn ($row) => [
                    (string) $row->branch_code,
                    (string) $row->branch,
                    (int) $row->population,
                    (int) $row->active,
                    (int) $row->inactive,
                    (int) $row->qty,
                    $row->total,
                ])->all(),
            ],
            'mesin' => [
                ['Kode terminal', 'Jenis', 'Merchant', 'Kode cabang', 'Cabang', 'Baris transaksi', 'Nominal (Rp)'],
                $machines->map(fn ($row) => [
                    (string) $row->terminal_code,
                    (string) $row->type,
                    (string) ($row->merchant_name ?? ''),
                    (string) $row->branch_code,
                    (string) $row->branch,
                    (int) $row->qty,
                    $row->total,
                ])->all(),
            ],
            'detail' => [
                ['Tanggal', 'Jam', 'Kode terminal', 'Jenis', 'Merchant', 'Kode cabang', 'Cabang', 'Kanal', 'PCODE', 'RESPCODE', 'Nominal (Rp)'],
                $details->map(fn ($row) => [
                    (string) $row->local_date,
                    $this->formatTime($row->local_time),
                    (string) $row->terminal_code,
                    (string) $row->type,
                    (string) ($row->merchant_name ?? ''),
                    (string) ($row->branch_code ?? ''),
                    (string) $row->branch,
                    (string) $row->channel,
                    $row->pcode !== null ? (string) $row->pcode : '',
                    $row->respcode !== null ? (string) $row->respcode : '',
                    $row->nominal,
                ])->all(),
            ],
            default => [
                ['Tanggal', 'Baris transaksi', 'Nominal (Rp)'],
                $daily->map(fn ($day) => [$day->day, (int) $day->qty, $day->total])->all(),
            ],
        };
    }

    private function fillSheet(Worksheet $sheet, array $headers, array $rows, array $types, array $widths): void
    {
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        foreach ($headers as $i => $label) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValueExplicit($col.'1', $label, DataType::TYPE_STRING);
            $sheet->getColumnDimension($col)->setWidth($widths[$i] ?? 20);
        }

        foreach ($rows as $rowIndex => $row) {
            $excelRow = $rowIndex + 2;
            foreach ($row as $colIndex => $value) {
                $col = Coordinate::stringFromColumnIndex($colIndex + 1);
                $dataType = $types[$colIndex] ?? DataType::TYPE_STRING;
                $sheet->setCellValueExplicit($col.$excelRow, $value, $dataType);
            }
        }

        $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
        $sheet->freezePane('A2');
    }

    private function formatTime(?string $time): string
    {
        $digits = preg_replace('/\D/', '', (string) $time);
        if ($digits !== '' && strlen($digits) <= 6) {
            return implode(':', str_split(str_pad($digits, 6, '0', STR_PAD_LEFT), 2));
        }

        return (string) $time;
    }

    private function safeCsvCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && str_contains('=+-@', $value[0])) {
            return "'".$value;
        }

        return $value;
    }
}
