<?php

namespace App\Services\Imports;

use App\Http\Middleware\EnsureGlobalAdministrator;
use App\Models\User;
use App\Services\AuditLog;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImportService
{
    public function __construct(
        private BatchAccess $access,
        private ImportValidator $validator,
        private TransactionPeriods $periods,
        private BatchWriter $writer,
    ) {}

    public function preview(User $actor, array $data): int
    {
        $file = $data['file'];
        $name = Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs('imports', $name, 'local');
        if (! $path) {
            AuditLog::record('import.upload', $actor->id, result: 'failed');
            throw ValidationException::withMessages(['file' => 'Berkas tidak dapat disimpan di penyimpanan privat.']);
        }

        try {
            $local = Storage::disk('local')->path($path);
            $sheet = $data['sheet'] ?? null;
            $source = new SpreadsheetSource($local, $data['source'], $sheet);
            $inspection = $this->validator->inspect($actor, $data['source'], $source);
            $attributes = [
                'source' => $data['source'], 'reference' => (string) Str::ulid(),
                'file_path' => $path, 'file_hash' => hash_file('sha256', $local), 'csv_sheet' => $sheet,
                'user_id' => $actor->id, 'created_at' => now(),
            ];

            return DB::transaction(function () use ($actor, $inspection, $attributes) {
                $current = User::lockForUpdate()->findOrFail($actor->id);
                abort_unless($current->is_active && $current->session_version === $actor->session_version
                    && $current->can('imports.create'), 403);
                abort_if($inspection->newBranchCodes && ! EnsureGlobalAdministrator::allows($current), 403);
                $attributes['pending_branch_codes'] = $inspection->newBranchCodes
                    ? json_encode($inspection->newBranchCodes, JSON_THROW_ON_ERROR) : null;
                $id = DB::table('import_batches')->insertGetId($attributes + $this->validationFields($inspection));
                // Batch global dengan cakupan yang tidak lengkap tetap khusus akses global.
                $codes = $actor->all_branches
                    ? ($inspection->scopeComplete ? $inspection->branchCodes : [])
                    : [$actor->branch_id => $inspection->branchCodes[$actor->branch_id] ?? null];
                foreach ($codes as $branchId => $code) {
                    DB::table('import_batch_branches')->insert([
                        'import_batch_id' => $id, 'branch_id' => $branchId, 'preview_code' => $code,
                    ]);
                }
                AuditLog::record('import.upload', $actor->id, 'batch', $id);
                AuditLog::record('import.preview', $actor->id, 'batch', $id, $inspection->errorCount ? 'failed' : 'success');

                return $id;
            });
        } catch (Throwable $e) {
            // Hanya berkas baru yang belum mempunyai riwayat yang dibersihkan.
            Storage::disk('local')->delete($path);
            $this->failure($actor, 'import.upload', null, $e);
        }
    }

    private function validationFields(Inspection $inspection): array
    {
        return [
            'status' => $inspection->errorCount ? 'rejected' : 'preview',
            'row_count' => $inspection->rowCount, 'error_count' => $inspection->errorCount,
            'issues' => json_encode($inspection->issues, JSON_THROW_ON_ERROR), 'updated_at' => now(),
        ];
    }

    private function source(object $batch): ?SpreadsheetSource
    {
        if (! $batch->file_path || ! $batch->file_hash) {
            return null;
        }
        $path = Storage::disk('local')->path($batch->file_path);
        if (! is_file($path) || ! is_readable($path) || hash_file('sha256', $path) !== $batch->file_hash) {
            return null;
        }

        return new SpreadsheetSource($path, $batch->source, $batch->csv_sheet);
    }

    public function sample(object $batch): array
    {
        $sample = [];
        foreach ($this->source($batch)?->rows() ?? [] as $record) {
            if (isset($record['data'])) {
                $sample[] = $record;
            }
            if (count($sample) === 10) {
                break;
            }
        }

        return $sample;
    }

    private function previewBranchCodes(int $batchId, bool $hasNewBranches): array
    {
        // Periksa sebelum validasi baris agar kode yang diganti tidak dianggap cabang asing.
        $links = DB::table('import_batch_branches as link')
            ->join('branches as b', 'b.id', '=', 'link.branch_id')
            ->where('link.import_batch_id', $batchId)->orderBy('link.branch_id')
            ->lockForUpdate()->get(['link.branch_id', 'link.preview_code', 'b.code']);

        if ((! $hasNewBranches && $links->isEmpty()) || $links->contains(fn ($link) => $link->preview_code !== strtoupper($link->code))) {
            throw ValidationException::withMessages([
                'batch' => 'Pemetaan kode cabang berubah atau belum tercatat. Buat pratinjau baru dengan mengunggah ulang berkas.',
            ]);
        }

        return $links->pluck('preview_code', 'branch_id')->all();
    }

    public function publish(User $actor, int $id): bool
    {
        return $this->change($actor, $id, 'import.publish', function (User $current, object $batch) {
            if ($batch->status !== 'preview') {
                throw ValidationException::withMessages(['batch' => 'Hanya batch pratinjau yang bisa dipublikasikan.']);
            }
            $source = $this->source($batch);
            if (! $source) {
                throw ValidationException::withMessages(['file' => 'Berkas berubah atau hilang. Unggah kembali untuk diperiksa.']);
            }
            $newBranches = json_decode($batch->pending_branch_codes ?? '[]', true, 512, JSON_THROW_ON_ERROR);
            abort_if($newBranches && ! EnsureGlobalAdministrator::allows($current), 403);
            $approved = $this->previewBranchCodes($batch->id, (bool) $newBranches);
            $inspection = $this->validator->inspect($current, $batch->source, $source);
            $query = DB::table('import_batches')->where('id', $batch->id);
            if ($inspection->errorCount) {
                $query->update($this->validationFields($inspection));
                return false;
            }
            if ($approved !== $inspection->branchCodes || $newBranches !== $inspection->newBranchCodes
                || $inspection->rowCount !== $batch->row_count) {
                throw ValidationException::withMessages(['batch' => 'Data atau cabang berubah. Buat pratinjau baru.']);
            }

            $this->writer->insert($batch, $inspection, $current);
            $query->update(['status' => 'published', 'pending_branch_codes' => null, 'imported_at' => now(), 'updated_at' => now()]);

            return true;
        });
    }

    public function recover(User $actor, int $id, bool $restore): void
    {
        $action = $restore ? 'import.restore' : 'import.withdraw';
        $this->change($actor, $id, $action, function (User $current, object $batch) use ($restore) {
            abort_unless($this->access->canRecover($current, $batch), 403);
            if ($batch->status !== ($restore ? 'withdrawn' : 'published')) {
                throw ValidationException::withMessages(['batch' => 'Status batch telah berubah. Muat ulang halaman.']);
            }

            $links = DB::table('transactions as t')
                ->join('machine_snapshots as s', 's.id', '=', 't.machine_snapshot_id');
            if ($batch->source === 'master' && ! $restore
                && $links->join('import_batches as b', 'b.id', '=', 't.import_batch_id')
                    ->where('s.import_batch_id', $batch->id)->where('b.status', 'published')->exists()) {
                throw ValidationException::withMessages(['batch' => 'Tarik dahulu batch transaksi yang memakai master ini.']);
            }
            if ($batch->source === 'transaksi' && $restore) {
                if ($links->join('import_batches as b', 'b.id', '=', 's.import_batch_id')
                    ->where('t.import_batch_id', $batch->id)->where('b.status', '<>', 'published')->exists()) {
                    throw ValidationException::withMessages(['batch' => 'Pulihkan dahulu master mesin yang menjadi rujukan.']);
                }
                foreach ($this->periods->conflicts($this->periods->forBatch($batch->id)) as $conflict) {
                    throw ValidationException::withMessages(['batch' => 'Periode tumpang tindih dengan transaksi yang sudah terbit.']);
                }
            }

            DB::table('import_batches')->where('id', $batch->id)->update([
                'status' => $restore ? 'published' : 'withdrawn', 'updated_at' => now(),
            ]);

            return true;
        });
    }

    private function change(User $actor, int $id, string $action, Closure $operation): bool
    {
        abort_unless($this->access->canPublish($actor), 403);
        try {
            return DB::transaction(function () use ($actor, $id, $action, $operation) {
                // Serialisasi perubahan untuk demo. Kunci sebelum pembacaan periode di MySQL.
                $current = User::lockForUpdate()->findOrFail($actor->id);
                DB::table('branches')->orderBy('id')->lockForUpdate()->pluck('id');
                abort_unless($current->is_active && $current->session_version === $actor->session_version
                    && $this->access->canPublish($current), 403);
                $batch = $this->access->visible($current)->lockForUpdate()->find($id);
                abort_unless($batch, 403);

                $success = $operation($current, $batch);
                AuditLog::record($action, $current->id, 'batch', $id, $success ? 'success' : 'failed');

                return $success;
            }, 3);
        } catch (Throwable $e) {
            $this->failure($actor, $action, $id, $e);
        }
    }

    private function failure(User $actor, string $action, ?int $id, Throwable $e): never
    {
        AuditLog::record($action, $actor->id, 'batch', $id, 'failed');
        // Pesan QueryException berisi parameter SQL, termasuk detail transaksi.
        if ($e instanceof QueryException) {
            throw ValidationException::withMessages(['batch' => 'Penyimpanan gagal. Tidak ada data batch yang diubah.']);
        }
        throw $e;
    }
}
