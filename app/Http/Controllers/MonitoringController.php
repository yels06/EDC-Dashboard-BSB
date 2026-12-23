<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeriodRequest;
use App\Services\Monitoring\MonitoringData;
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
        $branches = $data->branches($account);
        $records = match ($page) {
            'dashboard' => $data->transactions($account, $filter)->limit(5)->get(),
            'transaksi' => $data->transactions($account, $filter)->paginate($perPage)->withQueryString(),
            'merchant', 'status-edc' => $data->machines($account, $filter)->paginate($perPage)->withQueryString(),
            default => null,
        };

        $branchSummary = $page === 'laporan' ? $data->branchSummary($account, $filter) : collect();
        $machineSummary = $page === 'laporan' ? $data->machines($account, $filter)->get() : collect();

        return view("pages.{$page}.index", compact('summary', 'filter', 'branches', 'records', 'branchSummary', 'machineSummary', 'perPage'));
    }
}
