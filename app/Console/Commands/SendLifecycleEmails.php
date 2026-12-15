<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\LifecycleService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendLifecycleEmails extends Command
{
    protected $signature = 'onboarding:send-daily {--dry-run : Show what would be queued, send nothing}';

    protected $description = 'Queue today\'s lifecycle email for every user within their first 30 days';

    public function handle(LifecycleService $life): int
    {
        if (! config('onboarding.enabled')) {
            $this->warn('Lifecycle emails are disabled (ONBOARDING_ENABLED=false).');

            return self::SUCCESS;
        }

        $dry = (bool) $this->option('dry-run');
        $tz  = config('onboarding.timezone');
        $now = Carbon::now($tz);

        if (! $dry) {
            $stale = $life->requeueStale();
            if ($stale > 0) {
                $this->info("Re-queued {$stale} stale pending email(s).");
            }
        }

        // if ($now->hour < (int) config('onboarding.send_hour')) {
        //     $this->line("Before send hour ({$now->format('H:i')} {$tz}); nothing to queue yet.");

        //     return self::SUCCESS;
        // }

        $total  = (int) config('onboarding.total_days');
        $oldest = $now->copy()->startOfDay()->subDays($total - 1)
            ->setTimezone(config('app.timezone'))
            ->toDateTimeString();

        $column  = config('onboarding.registered_at_column');
        $checked = 0;
        $queued  = 0;

        User::query()
            ->where($column, '>=', $oldest)
            ->whereNull('email_unsubscribed_at')
            ->whereNotNull('email')
            ->chunkById(200, function ($users) use ($life, $dry, $now, &$checked, &$queued) {
                foreach ($users as $user) {
                    $checked++;
                    $day = $life->dayNumber($user, $now);

                    if (! $life->isDue($day)) {
                        continue;
                    }

                    if ($dry) {
                        $this->line("  would queue: user {$user->user_id} day {$day}");
                        $queued++;

                        continue;
                    }

                    if ($life->enqueue((int) $user->user_id, $day)) {
                        $queued++;
                    }

                    break;
                }
            }, 'user_id');

        $verb = $dry ? 'would be queued' : 'queued';
        $this->info("Checked {$checked} user(s); {$queued} email(s) {$verb}.");

        return self::SUCCESS;
    }
}
