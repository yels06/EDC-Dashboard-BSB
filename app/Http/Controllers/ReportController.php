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
        $summary = $data->summary($request->user(), $filter);

        return $report->download($format, $filter, $summary['daily']);
    }

    public function print(PeriodRequest $request, MonitoringData $data): View
    {
        $filter = $request->validated();
        $summary = $data->summary($request->user(), $filter);

        return view('pages.laporan.cetak', compact('filter', 'summary'));
    }
}
