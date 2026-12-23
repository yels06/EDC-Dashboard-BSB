<?php

namespace App\Services\Imports;

use App\Http\Middleware\EnsureGlobalAdministrator;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ImportValidator
{
    public function __construct(private TransactionPeriods $periods) {}

    public function inspect(User $user, string $source, ImportSource $input): Inspection
    {
        $result = new Inspection();
        $branches = DB::table('branches')->when(! $user->all_branches, fn ($q) => $q->where('id', $user->branch_id))
            ->get(['id', 'code'])->mapWithKeys(fn ($branch) => [strtoupper($branch->code) => $branch->id]);
        abort_if(! $user->all_branches && ($user->branch_id === null || $branches->isEmpty()), 403);

        $terminals = [];
        foreach ($input->rows() as $record) {
            if ($record['row'] > 1 && ! ($record['header_error'] ?? false)) {
                ++$result->rowCount;
            }
            foreach ($record['errors'] ?? [] as $column => $reason) {
                $result->issue($record, $column, $reason);
            }
            $code = $record['data']['branch_code'] ?? $record['branch_code'] ?? null;
            if ($code === null) {
                $result->scopeComplete = false;
                continue;
            }
            $branch = $branches->get($code);
            if (! $branch) {
                abort_unless($user->all_branches, 403);
                if ($source === 'master' && ($record['bank_workbook'] ?? false) && isset($record['data'])
                    && EnsureGlobalAdministrator::allows($user)) {
                    $result->newBranchCodes[] = $code;
                } else {
                    $result->scopeComplete = false;
                    $result->issue($record, 'CABANG', 'Kode cabang belum terdaftar.');
                    continue;
                }
            } else {
                $result->branchCodes[$branch] = $code;
            }
            if (! isset($record['data'])) {
                continue;
            }
            $terminals[] = strtoupper($record['data']['terminal_code']);
            $result->records[] = $record + ['branch_id' => $branch];
        }

        ksort($result->branchCodes, SORT_NUMERIC);
        $result->newBranchCodes = array_values(array_unique($result->newBranchCodes));
        sort($result->newBranchCodes, SORT_STRING);
        if (! $result->records) {
            if (! $result->errorCount) {
                $result->issue(['sheet' => 'Berkas', 'row' => 1], 'Data', 'Tidak ada data untuk diimpor.');
            }
            return $result;
        }

        // Samakan pemeriksaan kode pada SQLite dan MySQL tanpa mengubah kode yang disimpan.
        $machines = DB::table('machines')->whereIn(DB::raw('UPPER(terminal_code)'), array_unique($terminals))
            ->when($source === 'transaksi' && ! $user->all_branches, fn ($q) => $q->whereIn('id',
                DB::table('machine_snapshots')->select('machine_id')->where('branch_id', $user->branch_id)))
            ->get(['id', 'terminal_code', 'type'])->keyBy(fn ($machine) => strtoupper($machine->terminal_code));
        $snapshots = DB::table('machine_snapshots as s')
            ->join('import_batches as b', 'b.id', '=', 's.import_batch_id')
            ->whereIntegerInRaw('s.machine_id', $machines->pluck('id')->all())
            ->when($source === 'transaksi', fn ($q) => $q->where('b.status', 'published')
                ->whereIntegerInRaw('s.branch_id', array_keys($result->branchCodes)))
            ->get(['s.id', 's.machine_id', 's.branch_id', 's.effective_from', 's.effective_until'])
            ->groupBy('machine_id');

        $sqlite = DB::connection()->getDriverName() === 'sqlite';
        $seen = $ranges = $placements = $types = $codes = [];
        foreach ($result->records as $i => $record) {
            $data = $record['data'];
            $code = strtoupper($data['terminal_code']);
            $machine = $machines->get($code);
            $placements[$code] ??= $machine ? $snapshots->get($machine->id, collect())->all() : [];
            $type = $record['sheet'] === 'MINI ATM' ? 'Mini ATM' : 'EDC';
            $types[$code] ??= $machine->type ?? $type;
            $codes[$code] ??= $machine->terminal_code ?? $data['terminal_code'];
            if ($types[$code] !== $type || $codes[$code] !== $data['terminal_code']) {
                $result->issue($record, 'TERMINAL', 'Penulisan kode atau jenis mesin tidak konsisten.');
                continue;
            }

            if ($source === 'master') {
                $result->records[$i]['machine_id'] = $machine?->id;
                $result->records[$i]['type'] = $type;
                $this->checkPlacement($user, $result, $record, $placements[$code]);
                continue;
            }

            // SQLite bisa menyimpan desimal besar sebagai REAL dan membulatkan sen.
            if ($sqlite && number_format((float) $data['nominal'], 2, '.', '') !== $data['nominal']) {
                $result->issue($record, 'NOMINAL', 'Presisi nominal melebihi kemampuan SQLite lokal.');
                continue;
            }
            if ($sqlite && isset($data['amount']) && number_format((float) $data['amount'], 2, '.', '') !== $data['amount']) {
                $result->issue($record, 'AMOUNT', 'Presisi amount melebihi kemampuan SQLite lokal.');
                continue;
            }
            $matching = array_filter($placements[$code], fn ($s) => $s->branch_id == $record['branch_id']
                && $s->effective_from <= $data['local_date']
                && ($s->effective_until === null || $s->effective_until >= $data['local_date']));
            if (count($matching) !== 1) {
                $result->issue($record, 'TERMINAL', 'Harus ada tepat satu penempatan mesin terbit untuk cabang dan tanggal ini.');
                continue;
            }
            $result->records[$i]['machine_snapshot_id'] = reset($matching)->id;

            // Kesamaan seluruh nilai hasil normalisasi adalah sinyal pemeriksaan, bukan ID bank.
            $key = json_encode($data, JSON_THROW_ON_ERROR);
            if (isset($seen[$key])) {
                $result->issue($record, 'TERMINAL', 'Duplikat baris '.$seen[$key].' pada lembar yang sama.');
                continue;
            }
            $seen[$key] = $record['row'];
            $group = $record['branch_id'].'|'.$data['channel'];
            $ranges[$group] ??= [
                'branch_id' => $record['branch_id'], 'channel' => $data['channel'],
                'first_day' => $data['local_date'], 'last_day' => $data['local_date'], 'record' => $record,
            ];
            $ranges[$group]['first_day'] = min($ranges[$group]['first_day'], $data['local_date']);
            $ranges[$group]['last_day'] = max($ranges[$group]['last_day'], $data['local_date']);
        }
        foreach ($this->periods->conflicts($ranges) as $range) {
            $result->issue($range['record'], 'TANGGAL',
                'Risiko duplikasi. Periode cabang dan kanal ini tumpang tindih dengan batch terbit.');
        }

        return $result;
    }

    private function checkPlacement(User $user, Inspection $result, array $record, array &$placements): void
    {
        $data = $record['data'];
        foreach ($placements as $other) {
            abort_if(! $user->all_branches && $other->branch_id != $user->branch_id, 403);
            if ($data['effective_from'] <= ($other->effective_until ?? '9999-12-31')
                && ($data['effective_until'] ?? '9999-12-31') >= $other->effective_from) {
                $result->issue($record, 'MULAI', 'Periode mesin tumpang tindih dengan penempatan tersimpan atau baris lain.');
                return;
            }
        }
        $placements[] = (object) [
            'branch_id' => $record['branch_id'], 'effective_from' => $data['effective_from'],
            'effective_until' => $data['effective_until'],
        ];
    }
}
