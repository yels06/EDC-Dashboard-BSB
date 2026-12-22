<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeriodRequest;
use App\Services\Monitoring\MonitoringData;
use App\Services\Reports\DailyReport;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController
{
    public function download(PeriodRequest $request, MonitoringData $data, DailyReport $report, string $format): StreamedResponse
    {
        $filter = $request->validated();
        $type = $request->query('type', 'harian');
        abort_unless(in_array($type, ['harian', 'cabang', 'mesin', 'detail'], true), 404);

        $account = $request->user();
        $all = $format === 'xlsx';
        $daily = $all || $type === 'harian' ? $data->summary($account, $filter)['daily'] : collect();
        $branchSummary = $all || $type === 'cabang' ? $data->branchSummary($account, $filter) : collect();
        $machineSummary = $all || $type === 'mesin' ? $data->machines($account, $filter)->get() : collect();
        $details = $format === 'xlsx' || $type === 'detail'
            ? $data->transactions($account, $filter)->get()
            : collect();

        return $report->download($format, $filter, $daily, $branchSummary, $machineSummary, $details, $type);
    }

    public function print(PeriodRequest $request, MonitoringData $data): View
    {
        $filter = $request->validated();
        $account = $request->user();
        $summary = $data->summary($account, $filter);
        $branchSummary = $data->branchSummary($account, $filter);
        $machineSummary = $data->machines($account, $filter)->get();

        return view('pages.laporan.cetak', compact('filter', 'summary', 'branchSummary', 'machineSummary'));
    }
}
