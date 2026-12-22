<?php

namespace App\Services\Imports;

use App\Http\Middleware\EnsureGlobalAdministrator;
use App\Models\Branch;
use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class BatchWriter
{
    public function insert(object $batch, Inspection $inspection, User $actor): void
    {
        $common = ['import_batch_id' => $batch->id, 'created_at' => now(), 'updated_at' => now()];
        $newBranches = [];
        if ($inspection->newBranchCodes) {
            abort_unless($batch->source === 'master' && EnsureGlobalAdministrator::allows($actor), 403);
            foreach ($inspection->newBranchCodes as $code) {
                $branch = Branch::create(['code' => $code, 'name' => 'Cabang '.$code]);
                $newBranches[$code] = $branch->id;
                DB::table('import_batch_branches')->insert([
                    'import_batch_id' => $batch->id, 'branch_id' => $branch->id, 'preview_code' => $code,
                ]);
                AuditLog::record('branch.created', $actor->id, 'branch', $branch->id);
            }
        }
        $machines = $rows = [];
        foreach ($inspection->records as $record) {
            $data = $record['data'];
            if ($batch->source === 'transaksi') {
                $rows[] = $common + [
                    'machine_snapshot_id' => $record['machine_snapshot_id'],
                    'source_row' => $record['row'],
                ] + Arr::only($data, ['local_date', 'local_time', 'channel', 'nominal', 'amount', 'pcode', 'respcode']);
                continue;
            }

            $code = $data['terminal_code'];
            $machines[$code] ??= $record['machine_id'] ?? DB::table('machines')->insertGetId([
                'terminal_code' => $code, 'type' => $record['type'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $rows[] = $common + [
                'machine_id' => $machines[$code], 'branch_id' => $record['branch_id'] ?? $newBranches[$data['branch_code']],
            ] + Arr::only($data, ['merchant_name', 'effective_from', 'effective_until', 'admin_status']);
        }

        $table = $batch->source === 'master' ? 'machine_snapshots' : 'transactions';
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }
}
