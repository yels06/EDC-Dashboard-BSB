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

    private function table(string $sheet, iterable $rows, ?array $workbookHeaders = null, int $headerRow = 1): iterable
    {
        $headers = $workbookHeaders ?? config("imports.headers.$this->source");
        $validationHeaders = array_filter($headers);
        if ($workbookHeaders !== null) {
            $validationHeaders += $this->source === 'master'
                ? ['SELESAI' => 'effective_until']
                : ['KANAL' => 'channel'];
        }
        $normalizer = new RowNormalizer();
        foreach ($rows as $row => $cells) {
            if ($row > config('imports.max_rows') + $headerRow) {
                yield $this->error($sheet, $row, 'Data', 'Jumlah baris melebihi batas impor.');
                return;
            }
            if ($cells === null) {
                yield $this->error($sheet, $row, 'CSV', 'Gunakan CSV UTF-8, satu catatan per baris (maksimal 8 KiB) dan tanda petik yang lengkap.');
                return;
            }
            if ($row < $headerRow) {
                continue;
            }
            if ($row === $headerRow) {
                $columns = array_map(fn ($value) => is_string($value) ? strtoupper(trim($value)) : '', $cells);
                $missing = array_diff(array_keys($headers), $columns);
                if ($missing || count($columns) !== count($headers)) {
                    $reason = $missing ? 'Kolom wajib tidak ditemukan.' : 'Terdapat kolom tambahan atau berulang.';
                    yield $this->error($sheet, $row, $missing ? implode(', ', $missing) : 'Header', $reason) + ['header_error' => true];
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
            $values = [];
            foreach ($keys as $index => $key) {
                if ($key === null) {
                    continue;
                }
                $value = $cells[$index];
                if ($workbookHeaders !== null) {
                    $value = $this->workbookValue($key, $value);
                }
                if (is_int($value) || is_float($value)) {
                    $value = $this->excelNumber($key, $value);
                }
                $values[$key] = $value;
            }
            if ($workbookHeaders !== null && $this->source === 'transaksi') {
                $values['channel'] = $sheet;
            }
            yield [
                'sheet' => $sheet, 'row' => $row,
                ...($workbookHeaders === null ? [] : ['bank_workbook' => true]),
                ...$normalizer->normalize($this->source, $sheet, $values, $validationHeaders),
            ];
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
        $archiveError = $this->archiveError();
        if ($archiveError !== null) {
            yield $this->error('XLSX', 1, 'File', $archiveError);
            return;
        }
        $reader = (new Xlsx())->setReadDataOnly(true)->setReadEmptyCells(false);
        $info = $reader->listWorksheetInfo($this->path);
        $names = array_column($info, 'worksheetName');
        $layout = config("imports.workbooks.$this->source");
        $summary = $layout['summary_sheet'] ?? null;
        $bankWidth = count($layout['headers'] ?? []);
        $standardWidth = count(config("imports.headers.$this->source"));
        $bankWorkbook = ($summary !== null && in_array($summary, $names, true))
            || ($bankWidth !== $standardWidth && in_array($bankWidth, array_column($info, 'totalColumns'), true));
        $allowed = $sheets;
        if ($bankWorkbook && $summary !== null && in_array($summary, $names, true)) {
            $allowed[] = $summary;
        }
        if (count($info) !== count($allowed) || array_diff($allowed, $names)) {
            yield $this->error('XLSX', 1, 'Sheet', 'Nama dan jumlah lembar harus sesuai dengan daftar ini ('.implode(', ', $sheets).').');
            return;
        }

        $width = $bankWorkbook ? $bankWidth : $standardWidth;
        $maxHeaderRow = $bankWorkbook && $this->source === 'master' ? 2 : 1;
        $rows = 0;
        foreach ($info as $sheet) {
            $rows += max(0, $sheet['totalRows'] - $maxHeaderRow);
            if ($rows > config('imports.max_rows')) {
                yield $this->error($sheet['worksheetName'], 1, 'Ukuran', 'Jumlah baris seluruh lembar melebihi batas '.config('imports.max_rows').' baris.');
                return;
            }
            if ($sheet['totalColumns'] > $width) {
                yield $this->error($sheet['worksheetName'], 1, 'Ukuran', "Periksa format kolom. Format baku memerlukan $standardWidth kolom dan format sumber memerlukan $bankWidth kolom.");
                return;
            }
        }

        $calendar = Date::getExcelCalendar();
        try {
            $book = $reader->load($this->path);
            Date::setExcelCalendar($book->getExcelCalendar());
            $rows = 0;
            foreach ($allowed as $name) {
                $sheet = $book->getSheetByName($name);
                if (! $sheet || $sheet->getHighestDataRow() > config('imports.max_rows') + $maxHeaderRow
                    || Coordinate::columnIndexFromString($sheet->getHighestDataColumn()) > $width) {
                    yield $this->error($name, 1, 'Sheet', 'Struktur sheet tidak sesuai format impor.');
                    return;
                }
                $headerRow = 1;
                if ($maxHeaderRow === 2 && ! $this->hasHeaders($sheet, 1, $layout['headers'])) {
                    $headerRow = 2;
                }
                $rows += max(0, $sheet->getHighestDataRow() - $headerRow);
                if ($rows > config('imports.max_rows')) {
                    yield $this->error($name, $headerRow, 'Ukuran', 'Jumlah baris melewati batas impor.') + ['header_error' => true];
                    return;
                }
                // Lembar gabungan hanya rekap dari EDC dan MINI ATM.
                if ($bankWorkbook && $name === $summary) {
                    if (! $this->hasHeaders($sheet, $headerRow, $layout['headers'])) {
                        yield $this->error($name, $headerRow, 'Header', 'Header lembar gabungan tidak sesuai format master mesin.') + ['header_error' => true];
                    }
                    continue;
                }
                yield from $this->table($name, $this->excelRows($sheet, $width), $bankWorkbook ? $layout['headers'] : null, $headerRow);
            }
        } finally {
            Date::setExcelCalendar($calendar);
            if (isset($book)) {
                $book->disconnectWorksheets();
            }
        }
    }

    private function hasHeaders(Worksheet $sheet, int $row, array $headers): bool
    {
        $actual = [];
        for ($col = 1; $col <= count($headers); ++$col) {
            $value = $sheet->getCell([$col, $row])->getValue();
            $actual[] = is_string($value) ? strtoupper(trim($value)) : '';
        }

        return ! array_diff(array_keys($headers), $actual);
    }

    private function archiveError(): ?string
    {
        $zip = new ZipArchive();
        if ($zip->open($this->path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            return 'Arsip XLSX tidak dapat dibuka. Simpan ulang sebagai XLSX tanpa kata sandi.';
        }
        try {
            if ($zip->numFiles > 256) {
                return 'Arsip XLSX melebihi batas 256 bagian. Hapus objek atau lembar yang tidak diperlukan.';
            }
            if ($zip->locateName('[Content_Types].xml') === false
                || $zip->locateName('xl/workbook.xml') === false || $zip->locateName('_rels/.rels') === false) {
                return 'Struktur XLSX tidak lengkap. Simpan ulang sebagai buku kerja Excel (.xlsx).';
            }
            $expanded = 0;
            $limit = config('imports.max_expanded_kb');
            for ($i = 0; $i < $zip->numFiles; ++$i) {
                $entry = $zip->statIndex($i);
                if ($entry === false) {
                    return 'Salah satu bagian XLSX tidak dapat dibaca. Simpan ulang berkas.';
                }
                $expanded += $entry['size'];
                if ($expanded > $limit * 1024) {
                    return "Ukuran XLSX setelah diurai melebihi batas $limit KiB. Kurangi isi berkas.";
                }
                if ($entry['encryption_method'] !== ZipArchive::EM_NONE) {
                    return 'XLSX terenkripsi. Gunakan salinan uji tanpa kata sandi.';
                }
                $name = strtolower($entry['name']);
                if (str_ends_with($name, 'vbaproject.bin')) {
                    return 'XLSX memuat makro VBA. Gunakan berkas tanpa makro.';
                }
                if (str_ends_with($name, '.bin')
                    && ! preg_match('#\Axl/printerSettings/printerSettings[1-9][0-9]*\.bin\z#D', $entry['name'])) {
                    return 'XLSX memuat bagian biner yang tidak didukung. Hanya pengaturan printer Excel yang diperbolehkan.';
                }
            }

            // Periksa metadata sesudah semua batas ukuran dan enkripsi diperiksa.
            $types = $zip->getFromName('[Content_Types].xml');
            if ($types === false) {
                return 'Metadata XLSX tidak dapat dibaca. Simpan ulang berkas.';
            }
            if (preg_match('/macroEnabled|vbaProject|macroSheet/i', $types)) {
                return 'Format buku kerja mendukung makro. Gunakan XLSX biasa tanpa makro.';
            }

            return null;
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

    private function workbookValue(string $key, mixed $value): mixed
    {
        // KANTOR/VXBRCH dikirim sebagai bilangan bulat. Kode teks tetap dipertahankan.
        if ($key === 'branch_code' && (is_int($value) || is_float($value))) {
            return $value >= 0 && $value <= 999999999999999 && floor($value) == $value
                ? (string) (int) $value : false;
        }
        if ($key === 'local_time' && (is_int($value) || is_float($value))
            && $value >= 0 && $value <= 235959 && floor($value) == $value) {
            $value = (string) (int) $value;
        }
        if (is_string($value)) {
            $value = trim($value, ' ');
            if ($key === 'effective_from' && preg_match('#\A(\d{1,2})[/-](\d{1,2})[/-](\d{4})\z#D', $value, $parts)) {
                // Validitas kalender diperiksa oleh RowNormalizer agar pesan menunjuk ke kolom tanggal.
                return sprintf('%04d-%02d-%02d', $parts[3], $parts[2], $parts[1]);
            }
            if ($key === 'local_time' && preg_match('/\A\d{1,6}\z/D', $value)) {
                return implode(':', str_split(str_pad($value, 6, '0', STR_PAD_LEFT), 2));
            }
        }

        return $value;
    }

    private function excelNumber(string $key, int|float $number): string|false
    {
        if (in_array($key, ['nominal', 'amount'], true)) {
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
