<?php

namespace App\Http\Controllers\Settings;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuditController
{
    public function __invoke(): View
    {
        $logs = DB::table('audit_logs as log')
            ->leftJoin('users as actor', 'log.actor_id', '=', 'actor.id')
            ->select('log.*', 'actor.name as actor_name')
            ->orderByDesc('log.id')->paginate(20);

        return view('pages.pengaturan.aktivitas', compact('logs'));
    }
}
