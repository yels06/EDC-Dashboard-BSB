<?php

namespace App\Services\Monitoring;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MonitoringData
{
    public function branches(User $user): Collection
    {
        $allowed = DB::table('branches')->orderBy('code');
        if (! $user->all_branches) {
            abort_if($user->branch_id === null, 403);
            $allowed->where('id', $user->branch_id);
        }

        return $allowed->pluck('name', 'code');
    }

    // Cakupan akun diterapkan di server sebelum pilihan filter pengguna.
    private function scope(User $user, array $filter): Builder
    {
        $codes = $this->branches($user);
        if (isset($filter['branch'])) {
            abort_unless($codes->has($filter['branch']), 403);
            $codes = $codes->only($filter['branch']);
        }

        return DB::table('machine_snapshots as s')
            ->join('branches as b', 's.branch_id', '=', 'b.id')
            ->join('machines as m', 's.machine_id', '=', 'm.id')
            ->join('import_batches as master', 's.import_batch_id', '=', 'master.id')
            ->where('master.status', 'published')
            // PHP mengubah sebagian kunci menjadi integer. Bandingkan '1' dan '001' sebagai teks.
            ->whereIn('b.code', $codes->keys()->map(fn ($code) => (string) $code))
            ->when(! $user->all_branches, fn ($q) => $q->where('s.branch_id', $user->branch_id))
            ->where('s.effective_from', '<=', $filter['end'])
            ->where(fn ($q) => $q->whereNull('s.effective_until')->orWhere('s.effective_until', '>=', $filter['start']))
            ->when(isset($filter['q']) && trim($filter['q']) !== '', function ($query) use ($filter) {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($filter['q']));
                $term = '%'.$escaped.'%';
                $query->where(fn ($q) => $q->whereRaw("m.terminal_code like ? escape '!'", [$term])
                    ->orWhereRaw("s.merchant_name like ? escape '!'", [$term]));
            });
    }

    private function rows(User $user, array $filter): Builder
    {
        return $this->scope($user, $filter)
            ->join('transactions as t', 't.machine_snapshot_id', '=', 's.id')
            ->join('import_batches as batch', 't.import_batch_id', '=', 'batch.id')
            ->where('batch.status', 'published')
            ->whereColumn('t.local_date', '>=', 's.effective_from')
            ->where(fn ($q) => $q->whereNull('s.effective_until')->orWhereColumn('t.local_date', '<=', 's.effective_until'))
            ->whereBetween('t.local_date', [$filter['start'], $filter['end']])
            ->when(isset($filter['channel']), fn ($q) => $q->where('t.channel', $filter['channel']));
    }

    public function transactions(User $user, array $filter): Builder
    {
        return $this->rows($user, $filter)
            ->select('t.*', 'm.terminal_code', 'm.type', 's.merchant_name', 'b.code as branch_code', 'b.name as branch')
            ->orderByDesc('t.local_date')->orderByDesc('t.local_time')->orderByDesc('t.id');
    }

    private function latestSnapshots(User $user, array $filter): Builder
    {
        $snapshots = $this->scope($user, $filter);
        $latest = (clone $snapshots)
            ->selectRaw('s.machine_id, MAX(s.effective_from) as since')->groupBy('s.machine_id');

        return $snapshots
            ->joinSub($latest, 'last_snapshot', fn ($j) => $j
                ->on('last_snapshot.machine_id', '=', 's.machine_id')
                ->on('last_snapshot.since', '=', 's.effective_from'));
    }

    public function merchantCount(User $user, array $filter): int
    {
        // Belum ada ID merchant. Hitung nama unik dari penempatan terakhir setiap terminal.
        return $this->latestSnapshots($user, $filter)
            ->distinct()->count(DB::raw("NULLIF(LOWER(TRIM(s.merchant_name)), '')"));
    }

    public function machines(User $user, array $filter): Builder
    {
        $counts = $this->rows($user, $filter)
            ->selectRaw('s.machine_id, COUNT(*) as qty, SUM(t.nominal) as total')->groupBy('s.machine_id');

        return $this->latestSnapshots($user, $filter)
            ->leftJoinSub($counts, 'activity', 's.machine_id', '=', 'activity.machine_id')
            ->select('m.terminal_code', 'm.type', 's.merchant_name', 'b.code as branch_code', 'b.name as branch')
            ->selectRaw('COALESCE(activity.qty, 0) as qty, COALESCE(activity.total, 0) as total')
            ->orderBy('m.terminal_code');
    }

    public function branchSummary(User $user, array $filter): Collection
    {
        // Satu mesin dihitung pada setiap cabang tempat mesin terdaftar selama periode.
        // Nilai transaksi tetap mengikuti snapshot pada transaksi, bukan cabang terakhir.
        $population = $this->scope($user, $filter)
            ->selectRaw('b.code as branch_code, b.name as branch, COUNT(DISTINCT s.machine_id) as population')
            ->groupBy('b.code', 'b.name')
            ->orderBy('b.code')
            ->get()
            ->keyBy('branch_code');

        $activity = $this->rows($user, $filter)
            ->selectRaw('b.code as branch_code, COUNT(*) as qty, SUM(t.nominal) as total, COUNT(DISTINCT s.machine_id) as active')
            ->groupBy('b.code')
            ->get()
            ->keyBy('branch_code');

        return $population->map(function ($row) use ($activity) {
            $stat = $activity->get($row->branch_code);
            $active = (int) ($stat->active ?? 0);
            $pop = (int) $row->population;

            return (object) [
                'branch_code' => $row->branch_code,
                'branch' => $row->branch,
                'population' => $pop,
                'active' => $active,
                'inactive' => $pop - $active,
                'qty' => (int) ($stat->qty ?? 0),
                'total' => $stat->total ?? 0,
            ];
        })->values();
    }

    public function summary(User $user, array $filter): array
    {
        $population = $this->scope($user, $filter)->distinct()->count('s.machine_id');
        $machineTypes = $this->scope($user, $filter)
            ->selectRaw('m.type, COUNT(DISTINCT s.machine_id) as total')
            ->groupBy('m.type')->orderBy('m.type')->pluck('total', 'type');
        $rows = $this->rows($user, $filter);
        $totals = (clone $rows)->selectRaw('COUNT(*) as qty, SUM(t.nominal) as total,
            COUNT(DISTINCT s.machine_id) as active, MAX(batch.imported_at) as last_import')->first();
        $daily = (clone $rows)->selectRaw('t.local_date as day, COUNT(*) as qty, SUM(t.nominal) as total')
            ->groupBy('t.local_date')->orderBy('t.local_date')->get();
        $byChannel = (clone $rows)->selectRaw('t.channel, COUNT(*) as qty, SUM(t.nominal) as total')
            ->groupBy('t.channel')->orderBy('t.channel')->get()->keyBy('channel');
        $zeroNominal = (clone $rows)->where('t.nominal', 0)->count();
        $pairedRows = (int) (clone $rows)
            ->where('t.channel', 'MINI ATM')
            ->where('t.nominal', '>', 0)
            ->selectRaw('s.machine_id, t.local_date, t.local_time, t.nominal, COUNT(*) as pair_count')
            ->groupBy('s.machine_id', 't.local_date', 't.local_time', 't.nominal')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->sum('pair_count');

        return [
            'population' => $population, 'active' => (int) $totals->active,
            'inactive' => $population - $totals->active, 'qty' => (int) $totals->qty,
            'total' => $totals->total ?? 0, 'lastImport' => $totals->last_import,
            'daily' => $daily, 'byChannel' => $byChannel,
            'machineTypes' => $machineTypes,
            'zeroNominal' => $zeroNominal,
            'pairedRows' => $pairedRows,
        ];
    }
}
