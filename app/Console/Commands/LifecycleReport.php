<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LifecycleReport extends Command
{
    protected $signature = 'onboarding:report {--days=30 : Only emails sent in the last N days}';

    protected $description = 'Sent / opened / clicked report for each lifecycle email';

    public function handle(): int
    {
        $rows = DB::table('email_sequences')
            ->where('status', 'sent')
            ->where('sent_at', '>=', now()->subDays((int) $this->option('days')))
            ->selectRaw('stage, type, COUNT(*) AS sent,
                         SUM(opened_at IS NOT NULL) AS opened,
                         SUM(clicked_at IS NOT NULL) AS clicked')
            ->groupBy('stage', 'type')
            ->orderBy('stage')
            ->orderByDesc('clicked')
            ->get();

        $this->table(
            ['Stage', 'Email', 'Sent', 'Opened', 'Open %', 'Clicked', 'Click %'],
            $rows->map(fn ($r) => [
                $r->stage,
                $r->type,
                $r->sent,
                $r->opened,
                $r->sent ? round($r->opened / $r->sent * 100, 1) : 0,
                $r->clicked,
                $r->sent ? round($r->clicked / $r->sent * 100, 1) : 0,
            ])->all()
        );

        $this->line('Note: open rates are approximate (Apple Mail / Gmail proxies). Clicks are the reliable signal.');

        return self::SUCCESS;
    }
}
