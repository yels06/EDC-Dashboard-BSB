<?php

namespace App\Services\Reports;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DailyReport
{
    public function download(string $format, array $filter, Collection $daily): StreamedResponse
    {
        $columns = ['Tanggal', 'Baris transaksi', 'Nominal (Rp)'];
        $rows = $daily->map(fn ($day) => [$day->day, (int) $day->qty, $day->total])->all();
        $file = 'rekap-harian-'.$filter['start'].'-'.$filter['end'].'.'.$format;

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($columns, $rows) {
                $output = fopen('php://output', 'wb');
                fputcsv($output, $columns, ',', '"', '');
                foreach ($rows as $row) {
                    fputcsv($output, $row, ',', '"', '');
                }
                fclose($output);
            }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return response()->streamDownload(function () use ($columns, $rows) {
            $book = new Spreadsheet();
            $sheet = $book->getActiveSheet()->setTitle('Rekap harian');
            $sheet->fromArray([$columns, ...$rows], null, 'A1', true);
            $sheet->getStyle('A1:C1')->getFont()->setBold(true);
            $sheet->freezePane('A2');
            foreach (['A', 'B', 'C'] as $col) {
                $sheet->getColumnDimension($col)->setWidth(24);
            }
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $file, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
