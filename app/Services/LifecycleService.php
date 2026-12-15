<?php

namespace App\Services;

use App\Jobs\SendLifecycleEmailJob;
use App\Models\EmailSequence;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use LogicException;

class LifecycleService
{
    public const STAGE_WELCOME = 'W';
    public const STAGE_NO_INVOICE = 'A';
    public const STAGE_UNPAID = 'B';
    public const STAGE_PAID = 'C';

    /**
     * Day 1 = registration day (in the configured timezone).
     */
    public function dayNumber(User $user, ?Carbon $now = null): int
    {
        $tz  = config('onboarding.timezone');
        $now = ($now ?? Carbon::now())->copy()->setTimezone($tz)->startOfDay();

        $registered = Carbon::parse($user->{config('onboarding.registered_at_column')})
            ->setTimezone($tz)
            ->startOfDay();

        return (int) round(abs($registered->diffInDays($now))) + 1;
    }

    /**
     * Cadence rule: daily until `daily_until_day`, then every `then_every_days`.
     */
    public function isDue(int $day): bool
    {
        $total = (int) config('onboarding.total_days');
        $until = (int) config('onboarding.daily_until_day');
        $every = max(1, (int) config('onboarding.then_every_days'));

        if ($day < 1 || $day > $total) {
            return false;
        }

        if ($day <= $until) {
            return true;
        }

        return (($day - $until) % $every) === 0;
    }

    /**
     * Decided at SEND time so it always reflects the user's current state.
     */
    public function resolveStage(User $user): string
    {
        if (! method_exists($user, 'hasPremiumPlan') || ! method_exists($user, 'invoices')) {
            throw new LogicException('User model must implement hasPremiumPlan() and invoices().');
        }

        if ($user->hasPremiumPlan()) {
            return self::STAGE_PAID;
        }

        if ($user->invoices()->exists()) {
            return self::STAGE_UNPAID;
        }

        return self::STAGE_NO_INVOICE;
    }

    /**
     * Next email in this user's current stage list, or null if exhausted + 'skip'.
     */
    public function pickTemplate(User $user, string $stage, int $day): ?array
    {
        if ($stage === self::STAGE_WELCOME) {
            return config('onboarding.emails.welcome');
        }

        $list = config("onboarding.emails.{$stage}", []);

        if (empty($list)) {
            return null;
        }

        $alreadySent = EmailSequence::where('user_id', $user->user_id)
            ->where('stage', $stage)
            ->where('status', EmailSequence::STATUS_SENT)
            ->count();

        if ($alreadySent >= count($list)) {
            if (config('onboarding.on_exhausted') !== 'cycle') {
                return null;
            }
            $alreadySent %= count($list);
        }

        return $list[$alreadySent];
    }

    /**
     * Create the (user, day) row and queue it. The unique key makes this
     * safe to call many times: only the first call queues a job.
     */
    public function enqueue(int $userId, int $day): bool
    {
        $now = now();

        $inserted = EmailSequence::query()->insertOrIgnore([
            'user_id'      => $userId,
            'day_number'   => $day,
            'type'         => 'pending',
            'status'       => EmailSequence::STATUS_PENDING,
            'scheduled_at' => $now,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        if (! $inserted) {
            return false;
        }

        $id = EmailSequence::where('user_id', $userId)->where('day_number', $day)->value('id');

        SendLifecycleEmailJob::dispatch((int) $id);

        return true;
    }

    /**
     * Re-dispatch rows whose job was lost (queue flushed, worker crash...).
     * The job claims the row atomically, so a duplicate dispatch is harmless.
     */
    public function requeueStale(int $minutes = 15, int $limit = 500): int
    {
        $ids = EmailSequence::where('status', EmailSequence::STATUS_PENDING)
            ->whereNotNull('day_number')
            ->where('scheduled_at', '<', now()->subMinutes($minutes))
            ->limit($limit)
            ->pluck('id');

        foreach ($ids as $id) {
            SendLifecycleEmailJob::dispatch((int) $id);
        }

        return $ids->count();
    }

    public function unsubscribeUrl(User $user): string
    {
        return URL::signedRoute('email.unsubscribe', ['user' => $user->user_id]);
    }

    /**
     * Hosts whose links may be click-tracked / redirected to.
     */
    public static function allowedHosts(): array
    {
        $hosts = (array) config('onboarding.allowed_hosts', []);

        if ($appHost = parse_url((string) config('app.url'), PHP_URL_HOST)) {
            $hosts[] = $appHost;
        }

        return array_values(array_unique(array_map('strtolower', $hosts)));
    }
}
