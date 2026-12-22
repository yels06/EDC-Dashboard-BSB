<?php

namespace App\Services\Imports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;
use ZipArchive;

class SpreadsheetSource implements ImportSource
{
    public function __construct(
        private readonly string $path,
        private readonly string $source,
        private readonly ?string $sheet = null,
    ) {}

    public function rows(): iterable
    {
        $sheets = config('imports.sheets')[$this->source] ?? [];
        $type = strtolower(pathinfo($this->path, PATHINFO_EXTENSION));
        if (! $sheets || ! in_array($type, ['csv', 'xlsx'], true) || ! is_file($this->path)
            || ! is_readable($this->path) || ! filesize($this->path) || filesize($this->path) > config('imports.max_kb') * 1024) {
            yield $this->error('Berkas', 1, 'File', 'Periksa jenis sumber, format, ukuran, dan ketersediaan berkas.');
            return;
        }
        if ($type === 'csv' && ! in_array($this->sheet, $sheets, true)) {
            yield $this->error('CSV', 1, 'Sheet', 'Pilih satu jenis mesin atau kanal yang sesuai dengan sumber CSV.');
            return;
        }

        $hasRows = false;
        try {
            $records = $type === 'csv'
                ? $this->table($this->sheet, $this->csvRows())
                : $this->workbook($sheets);
            foreach ($records as $record) {
                $hasRows = true;
                yield $record;
            }
        } catch (Throwable) {
            // Parser dapat menyertakan isi sel dan jalur privat dalam pesan kesalahan.
            yield $this->error('Berkas', 1, 'File', 'Berkas tidak dapat dibaca. Periksa format dan integritas berkas.');
            return;
        }
        if (! $hasRows) {
            yield $this->error('Berkas', 1, 'Data', 'Berkas harus memuat setidaknya satu baris data.');
        }
    }

    private function table(string $sheet, iterable $rows): iterable
    {
        $headers = config("imports.headers.$this->source");
        $normalizer = new RowNormalizer();
        foreach ($rows as $row => $cells) {
            if ($row > config('imports.max_rows') + 1) {
                yield $this->error($sheet, $row, 'Data', 'Jumlah baris melebihi batas impor.');
                return;
            }
            if ($cells === null) {
                yield $this->error($sheet, $row, 'CSV', 'Gunakan CSV UTF-8, satu catatan per baris (maksimal 8 KiB) dan tanda petik yang lengkap.');
                return;
            }
            if ($row === 1) {
                $columns = array_map(fn ($value) => is_string($value) ? strtoupper(trim($value)) : '', $cells);
                $missing = array_diff(array_keys($headers), $columns);
                if ($missing || count($columns) !== count($headers)) {
                    $reason = $missing ? 'Kolom wajib tidak ditemukan.' : 'Terdapat kolom tambahan atau berulang.';
                    yield $this->error($sheet, 1, $missing ? implode(', ', $missing) : 'Header', $reason);
                    return;
                }
                $keys = array_map(fn ($column) => $headers[$column], $columns);
                continue;
            }
            if (! array_filter($cells, fn ($value) => $value !== null && $value !== '')) {
                continue;
            }
            if (count($cells) !== count($keys)) {
                yield $this->error($sheet, $row, 'Kolom', 'Jumlah kolom tidak sesuai dengan header.');
                continue;
            }
            $values = array_combine($keys, $cells);
            foreach ($values as $key => $value) {
                if (is_int($value) || is_float($value)) {
                    $values[$key] = $this->excelNumber($key, $value);
                }
            }
            yield ['sheet' => $sheet, 'row' => $row, ...$normalizer->normalize($this->source, $sheet, $values)];
        }
    }

    private function csvRows(): iterable
    {
        // Baca teks CSV langsung supaya kode dan desimal tidak dikonversi otomatis.
        $file = fopen($this->path, 'rb');
        try {
            $row = 0;
            while (($line = fgets($file, 8194)) !== false) {
                ++$row;
                if ($row === 1) {
                    $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
                    $delimiter = str_contains($line, ';') ? ';' : ',';
                    // str_getcsv sendiri dapat menyatukan nilai rusak seperti "12"3 menjadi 123.
                    $field = '(?:"(?:[^"\r\n]++|"")*+"|[^"\r\n'.$delimiter.']*+)';
                    $linePattern = '/^'.$field.'(?:'.$delimiter.$field.')*+\r?\n?$/D';
                }
                if (strlen($line) > 8192 || ! mb_check_encoding($line, 'UTF-8')
                    || str_contains($line, "\0") || ! preg_match($linePattern, $line)) {
                    yield $row => null;
                    return;
                }
                yield $row => str_getcsv($line, $delimiter, '"', '');
            }
            if (! feof($file)) {
                yield $row + 1 => null;
            }
        } finally {
            fclose($file);
        }
    }

    private function workbook(array $sheets): iterable
    {
        if (! $this->validArchive()) {
            yield $this->error('XLSX', 1, 'File', 'Gunakan XLSX tanpa makro atau enkripsi dengan ukuran terurai sesuai batas.');
            return;
        }
        $reader = (new Xlsx())->setReadDataOnly(true)->setReadEmptyCells(false);
        $info = $reader->listWorksheetInfo($this->path);
        if (count($info) !== count($sheets) || array_diff($sheets, array_column($info, 'worksheetName'))) {
            yield $this->error('XLSX', 1, 'Sheet', 'Nama dan jumlah lembar harus sesuai dengan daftar ini ('.implode(', ', $sheets).').');
            return;
        }

        $width = count(config("imports.headers.$this->source"));
        $rows = 0;
        foreach ($info as $sheet) {
            $rows += max(0, $sheet['totalRows'] - 1);
            if ($rows > config('imports.max_rows') || $sheet['totalColumns'] > $width) {
                yield $this->error($sheet['worksheetName'], 1, 'Ukuran', 'Jumlah baris atau kolom melewati batas format impor.');
                return;
            }
        }

        $calendar = Date::getExcelCalendar();
        try {
            $book = $reader->load($this->path);
            Date::setExcelCalendar($book->getExcelCalendar());
            foreach ($sheets as $name) {
                $sheet = $book->getSheetByName($name);
                if (! $sheet || $sheet->getHighestDataRow() > config('imports.max_rows') + 1
                    || Coordinate::columnIndexFromString($sheet->getHighestDataColumn()) > $width) {
                    yield $this->error($name, 1, 'Sheet', 'Struktur sheet tidak sesuai format impor.');
                    return;
                }
                yield from $this->table($name, $this->excelRows($sheet, $width));
            }
        } finally {
            Date::setExcelCalendar($calendar);
            if (isset($book)) {
                $book->disconnectWorksheets();
            }
        }
    }

    private function validArchive(): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($this->path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            return false;
        }
        try {
            if ($zip->numFiles > 256 || $zip->locateName('[Content_Types].xml') === false
                || $zip->locateName('xl/workbook.xml') === false || $zip->locateName('_rels/.rels') === false) {
                return false;
            }
            $expanded = 0;
            for ($i = 0; $i < $zip->numFiles; ++$i) {
                $entry = $zip->statIndex($i);
                $expanded += $entry['size'];
                if ($expanded > config('imports.max_expanded_kb') * 1024
                    || $entry['encryption_method'] !== ZipArchive::EM_NONE
                    || str_ends_with(strtolower($entry['name']), '.bin')) {
                    return false;
                }
            }

            return true;
        } finally {
            $zip->close();
        }
    }

    private function excelRows(Worksheet $sheet, int $width): iterable
    {
        $last = $sheet->getHighestDataRow();
        for ($row = 1; $row <= $last; ++$row) {
            $cells = [];
            for ($col = 1; $col <= $width; ++$col) {
                $cell = $sheet->getCell([$col, $row]);
                $cells[] = match ($cell->getDataType()) {
                    DataType::TYPE_FORMULA, DataType::TYPE_ERROR, DataType::TYPE_BOOL => false,
                    default => $cell->getValue(),
                };
            }
            yield $row => $cells;
        }
    }

    private function excelNumber(string $key, int|float $number): string|false
    {
        if ($key === 'nominal') {
            // Nominal lebih dari 15 digit signifikan harus dikirim sebagai teks.
            $decimal = json_encode($number);
            return $decimal !== false && strlen(str_replace(['-', '.'], '', $decimal)) <= 15 ? $decimal : false;
        }
        if ($key === 'local_time') {
            $seconds = $number * 86400;
            return $seconds >= 0 && round($seconds) < 86400 && abs($seconds - round($seconds)) < 0.00001
                ? gmdate('H:i:s', (int) round($seconds)) : false;
        }
        if (in_array($key, ['effective_from', 'effective_until', 'local_date'], true)
            && $number >= 1 && $number <= 2958465 && floor($number) == $number
            && ! ($number == 60 && Date::getExcelCalendar() === Date::CALENDAR_WINDOWS_1900)) {
            return Date::excelToDateTimeObject((int) $number)->format('Y-m-d');
        }

        // Kode angka dalam sel numerik bisa sudah kehilangan nol di depan.
        return false;
    }

    private function error(string $sheet, int $row, string $column, string $message): array
    {
        return ['sheet' => $sheet, 'row' => $row, 'errors' => [$column => $message]];
    }
}
