<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AuditLog
{
    // Hanya metadata terstruktur. Jangan teruskan input permintaan atau pesan exception.
    public static function record(
        string $action,
        ?int $actorId,
        ?string $subjectType = null,
        ?int $subjectId = null,
        string $result = 'success',
    ): void {
        DB::table('audit_logs')->insert([
            'actor_id' => $actorId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'result' => $result,
            'created_at' => now(),
        ]);
    }
}
