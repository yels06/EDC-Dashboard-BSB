<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureGlobalAdministrator;
use App\Http\Requests\UploadImportRequest;
use App\Services\Imports\BatchAccess;
use App\Services\Imports\ImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImportController
{
    public function __construct(private BatchAccess $access, private ImportService $imports) {}

    public function index(): View
    {
        return view('pages.impor.index');
    }

    public function store(UploadImportRequest $request): RedirectResponse
    {
        $id = $this->imports->preview($request->user(), $request->validated());

        return to_route('impor.show', $id);
    }

    public function history(Request $request): View
    {
        $user = $request->user();
        $batches = $this->access->visible($user)
            ->select('id', 'source', 'reference', 'status', 'created_at', 'row_count', 'error_count', 'user_id')
            ->orderByDesc('id')->paginate(15);
        foreach ($batches as $batch) {
            $batch->can_view = $this->access->canView($user, $batch);
        }

        return view('pages.impor.history', compact('batches'));
    }

    public function show(Request $request, int $batch): View
    {
        $user = $request->user();
        abort_unless($user->canAny(['imports.create', 'imports.history']), 403);
        $batch = $this->access->visible($user)->find($batch);
        abort_unless($batch && $this->access->canView($user, $batch), 403);

        $issues = json_decode($batch->issues ?? '[]', true);
        $sample = $batch->status === 'preview' ? $this->imports->sample($batch) : [];
        $newBranches = json_decode($batch->pending_branch_codes ?? '[]', true);
        $columns = config('imports.headers.'.$batch->source);
        $extra = $batch->source === 'master'
            ? ['STS' => 'admin_status']
            : ['AMOUNT' => 'amount', 'PCODE' => 'pcode', 'RESPCODE' => 'respcode'];
        foreach ($extra as $label => $field) {
            if (collect($sample)->contains(fn ($record) => array_key_exists($field, $record['data']))) {
                $columns[$label] = $field;
            }
        }
        $canPublish = $this->access->canPublish($user) && count($sample) > 0
            && (! $newBranches || EnsureGlobalAdministrator::allows($user));
        $canRecover = $this->access->canRecover($user, $batch);

        return view('pages.impor.show', compact('batch', 'sample', 'issues', 'newBranches', 'columns', 'canPublish', 'canRecover'));
    }

    public function publish(Request $request, int $batch): RedirectResponse
    {
        if (! $this->imports->publish($request->user(), $batch)) {
            return to_route('impor.show', $batch);
        }

        return to_route($request->user()->can('imports.history') ? 'impor.history' : 'impor')
            ->with('status', 'Batch berhasil dipublikasikan.');
    }

    public function withdraw(Request $request, int $batch): RedirectResponse
    {
        $this->imports->recover($request->user(), $batch, false);

        return to_route('impor.show', $batch)->with('status', 'Batch ditarik dari rekap. Riwayat tetap tersedia.');
    }

    public function restore(Request $request, int $batch): RedirectResponse
    {
        $this->imports->recover($request->user(), $batch, true);

        return to_route('impor.show', $batch)->with('status', 'Batch berhasil dipulihkan.');
    }
}
