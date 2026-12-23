<?php

namespace App\Services\Imports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TransactionPeriods
{
    // K02 sementara: tahan rentang inklusif yang beririsan per cabang dan kanal.
    // Agregasi per batch juga mencakup data lama tanpa identitas transaksi resmi.
    private function ranges(): Builder
    {
        return DB::table('transactions as t')
            ->join('machine_snapshots as s', 's.id', '=', 't.machine_snapshot_id')
            ->join('import_batches as b', 'b.id', '=', 't.import_batch_id')
            ->select('s.branch_id', 't.channel')
            ->selectRaw('MIN(t.local_date) as first_day, MAX(t.local_date) as last_day')
            ->groupBy('t.import_batch_id', 's.branch_id', 't.channel');
    }

    public function forBatch(int $id): array
    {
        return $this->ranges()->where('t.import_batch_id', $id)->get()
            ->map(fn ($range) => (array) $range)->all();
    }

    public function conflicts(array $ranges): iterable
    {
        if (! $ranges) {
            return;
        }

        $published = $this->ranges()->where('b.status', 'published')
            ->whereIn('s.branch_id', array_unique(array_column($ranges, 'branch_id')))
            ->havingRaw('MAX(t.local_date) >= ? AND MIN(t.local_date) <= ?', [
                min(array_column($ranges, 'first_day')), max(array_column($ranges, 'last_day')),
            ])->get()->groupBy(fn ($range) => $range->branch_id.'|'.$range->channel);

        foreach ($ranges as $range) {
            $key = $range['branch_id'].'|'.$range['channel'];
            foreach ($published->get($key, []) as $other) {
                if ($range['first_day'] <= $other->last_day && $range['last_day'] >= $other->first_day) {
                    yield $range;
                    break;
                }
            }
        }
    }
}
