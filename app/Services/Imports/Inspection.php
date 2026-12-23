<?php

namespace App\Services\Imports;

class Inspection
{
    public array $records = [];
    /** @var array<int, string> Kode ternormalisasi per ID cabang, termasuk nol di depan. */
    public array $branchCodes = [];
    /** @var list<string> Kode kantor baru yang akan didaftarkan saat publikasi master. */
    public array $newBranchCodes = [];
    public bool $scopeComplete = true;
    public array $issues = [];
    public int $rowCount = 0;
    public int $errorCount = 0;

    public function issue(array $record, string $column, string $reason): void
    {
        $this->errorCount++;
        if (count($this->issues) < 100) {
            $this->issues[] = [
                'sheet' => $record['sheet'], 'row' => $record['row'],
                'column' => $column, 'reason' => $reason,
            ];
        }
    }
}
