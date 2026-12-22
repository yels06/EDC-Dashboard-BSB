<?php

namespace Tests\Feature;

use App\Services\Imports\SpreadsheetSource;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SpreadsheetSourceTest extends TestCase
{
    private const TRANSAKSI = 'TERMINAL,CABANG,TANGGAL,JAM,KANAL,NOMINAL';

    private function csv(string $text, string $source = 'transaksi', ?string $sheet = 'ON US'): array
    {
        $disk = Storage::fake('source-reader');
        $disk->put('uji.csv', $text);

        return iterator_to_array((new SpreadsheetSource($disk->path('uji.csv'), $source, $sheet))->rows());
    }

    private function workbook(array $sheets, string $source): array
    {
        $path = Storage::fake('source-reader')->path('uji.xlsx');
        $book = new Spreadsheet();
        foreach ($sheets as $name => $rows) {
            $sheet = $name === array_key_first($sheets) ? $book->getActiveSheet() : $book->createSheet();
            $sheet->setTitle($name);
            foreach ($rows as $index => $values) {
                foreach ($values as $col => $value) {
                    $cell = $sheet->getCell([$col + 1, $index + 1]);
                    if (is_string($value) && ! str_starts_with($value, '=')) {
                        $cell->setValueExplicit($value, DataType::TYPE_STRING);
                    } else {
                        $cell->setValue($value);
                    }
                }
            }
        }
        (new Xlsx($book))->setPreCalculateFormulas(false)->save($path);
        $book->disconnectWorksheets();

        return iterator_to_array((new SpreadsheetSource($path, $source))->rows());
    }

    public function test_csv_preserves_codes_and_maps_headers_in_any_order(): void
    {
        $rows = $this->csv("\xEF\xBB\xBFcabang;TERMINAL;MERCHANT;MULAI;SELESAI\r\n"
            ."003a;000007;\"Koperasi; \"\"Melati\"\"\";2026-12-18;\r\n", 'master', 'EDC');

        $this->assertCount(1, $rows);
        $this->assertSame('EDC', $rows[0]['sheet']);
        $this->assertSame(2, $rows[0]['row']);
        $this->assertSame([
            'terminal_code' => '000007', 'branch_code' => '003A', 'merchant_name' => 'Koperasi; "Melati"',
            'effective_from' => '2026-12-18', 'effective_until' => null,
        ], $rows[0]['data']);
    }

    public function test_csv_decimals_are_not_converted_to_float(): void
    {
        $rows = $this->csv(self::TRANSAKSI."\n"
            ."0001,A,2026-12-18,00:00:00,ON US,999999999999999999.99\n"
            ."0002,A,2026-12-18,01:00:00,on us,-000.0\n"
            ."0003,A,2026-12-18,02:00:00,ON US,0010.1");

        $this->assertSame(['999999999999999999.99', '0.00', '10.10'], array_column(array_column($rows, 'data'), 'nominal'));
    }

    public function test_mapping_can_be_changed_without_changing_the_validation_rules(): void
    {
        $mapping = config('imports.headers.transaksi');
        unset($mapping['TERMINAL']);
        config(['imports.headers.transaksi' => ['TID' => 'terminal_code', ...$mapping]]);
        $rows = $this->csv("TID,CABANG,TANGGAL,JAM,KANAL,NOMINAL\n"
            ."ter0001,b,2026-12-18,00:00:00,ON US,0\n"
            ."ter 1,b,2026-12-18,00:00:00,ON US,0");

        $this->assertSame('ter0001', $rows[0]['data']['terminal_code']);
        $this->assertSame('B', $rows[0]['data']['branch_code']);
        $this->assertArrayHasKey('TID', $rows[1]['errors']);
    }

    public function test_invalid_values_are_reported_by_location_without_reflecting_input(): void
    {
        $rows = $this->csv(self::TRANSAKSI."\n\n"
            ."T01/RAHASIA,,2026-02-30,23:59:60,OFF US,1.123\n"
            ."T02,B,2026-12-18,00:00:00,ON US,=1+1\n"
            ."T01,A,2026-12-18,23:00:00,ON US,1e3");

        $this->assertSame(3, $rows[0]['row']);
        $this->assertSame('ON US', $rows[0]['sheet']);
        $this->assertSame(explode(',', self::TRANSAKSI), array_keys($rows[0]['errors']));
        $this->assertStringNotContainsString('RAHASIA', json_encode($rows));
        $this->assertArrayHasKey('NOMINAL', $rows[1]['errors']);
        $this->assertArrayHasKey('NOMINAL', $rows[2]['errors']);
        $errors = $this->csv("TERMINAL,CABANG,MERCHANT,MULAI,SELESAI\nT01,A,,2026-12-19,2026-12-18", 'master', 'EDC');
        $this->assertSame(['MERCHANT', 'SELESAI'], array_keys($errors[0]['errors']));
    }

    public function test_rejects_missing_duplicate_or_extra_headers_and_invalid_csv(): void
    {
        foreach ([
            '', self::TRANSAKSI, 'TERMINAL,CABANG,TANGGAL,JAM,KANAL,KANAL', self::TRANSAKSI.',LAiN',
            self::TRANSAKSI."\nT01,A,2026-12-18,00:00:00,ON US",
            self::TRANSAKSI."\nT01,A,2026-12-18,00:00:00,ON US,\"12",
            self::TRANSAKSI."\nT01,A,2026-12-18,00:00:00,ON US,\"12\"3",
            self::TRANSAKSI."\nT01,\xff,2026-12-18,00:00:00,ON US,2",
        ] as $text) {
            $this->assertArrayHasKey('errors', $this->csv($text)[0]);
        }
        $this->assertArrayHasKey('Sheet', $this->csv(self::TRANSAKSI, 'transaksi', null)[0]['errors']);
        $this->assertArrayHasKey('Sheet', $this->csv(self::TRANSAKSI, 'transaksi', 'EDC')[0]['errors']);
    }

    public function test_xlsx_checks_all_sheets_and_maps_native_dates_without_evaluating_formulas(): void
    {
        $headers = explode(',', self::TRANSAKSI);
        $date = Date::formattedPHPToExcel(2026, 12, 18);
        $rows = $this->workbook([
            'ON US' => [$headers, ['00001', 'A', $date, 32703 / 86400, 'ON US', 15000.25]],
            'OFF US' => [$headers],
            'MINI ATM' => [
                $headers, ['00002', 'B', '2026-12-19', 0, 'MINI ATM', '=1+2'],
                [123, 'B', '2026-12-19', 0, 'MINI ATM', 0],
            ],
        ], 'transaksi');

        $this->assertCount(3, $rows);
        $this->assertSame([
            'terminal_code' => '00001', 'branch_code' => 'A', 'local_date' => '2026-12-18',
            'local_time' => '09:05:03', 'channel' => 'ON US', 'nominal' => '15000.25',
        ], $rows[0]['data']);
        $this->assertSame('MINI ATM', $rows[1]['sheet']);
        $this->assertSame(2, $rows[1]['row']);
        $this->assertArrayHasKey('NOMINAL', $rows[1]['errors']);
        $this->assertArrayHasKey('TERMINAL', $rows[2]['errors']);
    }

    public function test_master_xlsx_requires_exact_sheets_and_at_least_one_data_row(): void
    {
        $headers = ['TERMINAL', 'CABANG', 'MERCHANT', 'MULAI', 'SELESAI'];
        $sheet = [$headers, ['001', 'A', 'Toko Uji', '2026-12-18', null]];
        $rows = $this->workbook(['MINI ATM' => [$headers], 'EDC' => $sheet], 'master');
        $this->assertSame('001', $rows[0]['data']['terminal_code']);
        $this->assertNull($rows[0]['data']['effective_until']);
        foreach ([
            ['EDC' => $sheet],
            ['EDC' => $sheet, 'Mini ATM' => [$headers]],
            ['EDC' => $sheet, 'MINI ATM' => [$headers], 'LAIN' => [$headers]],
            ['EDC' => $sheet, 'MINI ATM' => [['TERMINAL']]],
            ['EDC' => [$headers], 'MINI ATM' => [$headers]],
        ] as $sheets) {
            $rows = $this->workbook($sheets, 'master');
            $this->assertArrayHasKey('errors', end($rows));
        }
    }

    public function test_invalid_archives_and_limits_are_rejected(): void
    {
        $disk = Storage::fake('source-reader');
        $disk->put('salah.xlsx', 'ini bukan XLSX');
        $rows = iterator_to_array((new SpreadsheetSource($disk->path('salah.xlsx'), 'master'))->rows());
        $this->assertArrayHasKey('File', $rows[0]['errors']);

        config(['imports.max_rows' => 1]);
        $rows = $this->csv(self::TRANSAKSI.str_repeat("\nT01,A,2026-12-18,00:00:00,ON US,1.23", 2));
        $this->assertSame(3, $rows[1]['row']);
        $this->assertArrayHasKey('errors', $rows[1]);

        $sheet = [['TERMINAL', 'CABANG', 'MERCHANT', 'MULAI', 'SELESAI'], ['T01', 'A', 'Uji', '2026-12-18', null]];
        $sheets = ['EDC' => $sheet, 'MINI ATM' => $sheet];
        $this->assertArrayHasKey('Ukuran', $this->workbook($sheets, 'master')[0]['errors']);
        config(['imports.max_expanded_kb' => 1]);
        $this->assertArrayHasKey('File', $this->workbook($sheets, 'master')[0]['errors']);
        config(['imports.max_kb' => 1]);
        $this->assertArrayHasKey('File', $this->csv(str_repeat('A', 1025))[0]['errors']);
    }
}
