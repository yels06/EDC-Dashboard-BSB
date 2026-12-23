<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeriodRequest;
use App\Services\Monitoring\MonitoringData;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MonitoringController
{
    public function __invoke(PeriodRequest $request, MonitoringData $data): View
    {
        $page = $request->route()->getName();
        $filter = $request->validated();
        $perPage = $request->perPage();
        $account = $request->user();
        $summary = $data->summary($account, $filter);
        if ($page === 'dashboard' || $page === 'merchant') {
            $summary['merchantCount'] = $data->merchantCount($account, $filter);
        }
        $branches = $data->branches($account);

        if ($page === 'laporan') {
            $reportFilter = $request->safe()->except('per_page');
            $dailySummary = $this->paginateReport($summary['daily'], 'harian', $perPage);
            $branchSummary = $this->paginateReport($data->branchSummary($account, $filter), 'cabang', $perPage);
            $machineSummary = $this->paginateReport($data->machines($account, $filter), 'mesin', $perPage, $summary['population']);

            return view('pages.laporan.index', compact(
                'summary', 'filter', 'reportFilter', 'branches', 'perPage',
                'dailySummary', 'branchSummary', 'machineSummary'
            ));
        }

        $records = match ($page) {
            'dashboard' => $data->transactions($account, $filter)->limit(5)->get(),
            'transaksi' => $data->transactions($account, $filter)->paginate($perPage)->withQueryString(),
            'status-edc' => $data->machines($account, $filter)
                ->when($filter['activity'] ?? null, fn ($query, $activity) => $activity === 'active'
                    ? $query->whereNotNull('activity.machine_id')
                    : $query->whereNull('activity.machine_id'))
                ->reorder()
                ->orderByRaw('COALESCE(activity.qty, 0) DESC')
                ->orderBy('m.terminal_code')
                ->paginate($perPage)
                ->withQueryString(),
            'merchant' => $data->machines($account, $filter)->paginate($perPage)->withQueryString(),
            default => null,
        };

        return view("pages.{$page}.index", compact('summary', 'filter', 'branches', 'records', 'perPage'));
    }

    private function paginateReport(Collection|Builder $rows, string $section, int $perPage, ?int $total = null): LengthAwarePaginator
    {
        $pageName = $section.'_page';
        $total ??= $rows->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(LengthAwarePaginator::resolveCurrentPage($pageName), $lastPage);

        // Batasi kueri mesin sebelum mengambil data. Harian dan cabang sudah berupa koleksi.
        $items = $rows->forPage($page, $perPage);

        return (new LengthAwarePaginator(
            $items instanceof Builder ? $items->get() : $items->values(),
            $total, $perPage, $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => $pageName]
        ))->withQueryString()->fragment('rekap-'.$section);
    }
}
