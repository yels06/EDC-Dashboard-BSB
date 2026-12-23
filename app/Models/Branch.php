<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Branch extends Model
{
    protected $fillable = ['code', 'name'];

    public function scopeWithUsage(Builder $query): void
    {
        // Satu mesin bisa punya beberapa periode penempatan di cabang yang sama.
        $count = fn (string $table, string $expression = 'count(*)') => DB::table($table)
            ->selectRaw($expression)->whereColumn('branch_id', 'branches.id');

        $query->addSelect([
            'accounts_count' => $count('users'),
            'machines_count' => $count('machine_snapshots', 'count(distinct machine_id)'),
            'batches_count' => $count('import_batch_branches'),
        ]);
    }

    public function loadUsageForUpdate(): self
    {
        // Kunci langsung pada tiap tabel relasi agar aman di MySQL 8.4 (tanpa FOR UPDATE di subquery SELECT).
        $this->accounts_count = DB::table('users')->where('branch_id', $this->id)->lockForUpdate()->count();
        $this->machines_count = DB::table('machine_snapshots')->where('branch_id', $this->id)->lockForUpdate()->distinct()->count('machine_id');
        $this->batches_count = DB::table('import_batch_branches')->where('branch_id', $this->id)->lockForUpdate()->count();

        return $this;
    }

    public function hasUsage(): bool
    {
        return (int) $this->accounts_count + (int) $this->machines_count + (int) $this->batches_count > 0;
    }

    public function usageSummary(): string
    {
        $accounts = (int) $this->accounts_count;
        $machines = (int) $this->machines_count;
        $batches = (int) $this->batches_count;

        return "{$accounts} akun, {$machines} mesin, {$batches} batch impor";
    }
}
