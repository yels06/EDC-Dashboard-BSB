<?php

namespace App\Services\Imports;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class BatchAccess
{
    public function visible(User $user): Builder
    {
        $query = DB::table('import_batches');
        if ($user->all_branches) {
            return $query;
        }

        abort_if($user->branch_id === null, 403);
        // Jangan membuka batch campuran atau batch lama tanpa bukti cakupan.
        return $query->whereNull('pending_branch_codes')->whereIn('id', DB::table('import_batch_branches')
            ->where('branch_id', $user->branch_id)->select('import_batch_id'))
            ->whereNotIn('id', DB::table('import_batch_branches')
                ->where('branch_id', '<>', $user->branch_id)->select('import_batch_id'));
    }

    public function canView(User $user, object $batch): bool
    {
        if (in_array($batch->status, ['preview', 'rejected'], true)) {
            return $user->can('imports.create')
                && ((int) $batch->user_id === $user->id || $user->hasRole('Administrator'));
        }

        return $user->can('imports.history');
    }

    public function canPublish(User $user): bool
    {
        return $user->hasRole('Administrator') && $user->can('imports.create');
    }

    public function canRecover(User $user, object $batch): bool
    {
        // Batch demo/warisan tidak berasal dari alur validasi ini.
        return $batch->file_hash !== null && $this->canPublish($user) && $user->can('imports.history');
    }
}
