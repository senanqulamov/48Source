<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** The owner control console keeps its own trail, apart from the application's activity log. */
final class OwnerAudit
{
    public static function log(string $action, ?string $detail = null): void
    {
        try {
            DB::table('owner_audits')->insert([
                'actor' => auth()->user()?->name ?? 'owner',
                'action' => $action,
                'detail' => $detail ? mb_substr($detail, 0, 500) : null,
                'ip' => request()->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
        }
    }
}
