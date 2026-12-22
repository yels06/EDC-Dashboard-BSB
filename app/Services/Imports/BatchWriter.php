<?php

namespace App\Services\Imports;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class BatchWriter
{
    public function insert(object $batch, Inspection $inspection): void
    {
        $common = ['import_batch_id' => $batch->id, 'created_at' => now(), 'updated_at' => now()];
        $machines = $rows = [];
        foreach ($inspection->records as $record) {
            $data = $record['data'];
            if ($batch->source === 'transaksi') {
                $rows[] = $common + [
                    'machine_snapshot_id' => $record['machine_snapshot_id'],
                    'source_row' => $record['row'],
                ] + Arr::only($data, ['local_date', 'local_time', 'channel', 'nominal']);
                continue;
            }

            $code = $data['terminal_code'];
            $machines[$code] ??= $record['machine_id'] ?? DB::table('machines')->insertGetId([
                'terminal_code' => $code, 'type' => $record['type'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $rows[] = $common + [
                'machine_id' => $machines[$code], 'branch_id' => $record['branch_id'],
            ] + Arr::only($data, ['merchant_name', 'effective_from', 'effective_until']);
        }

        $table = $batch->source === 'master' ? 'machine_snapshots' : 'transactions';
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }
}
