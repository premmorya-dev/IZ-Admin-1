<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\LifecycleService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Compatibility shim.
 *
 * - Keeps `SendOnboardingEmailJob::scheduleFor($user)` working, so the
 *   registration code (email AND Google signup) needs NO change.
 * - handle() is a no-op: it only exists so jobs of the OLD system that are
 *   still sitting in the queue at deploy time finish harmlessly.
 *   (Keep app/Enums/EmailType.php until those old jobs have drained.)
 */
class SendOnboardingEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $userId = 0,
        public mixed $type = null,
    ) {
        $this->onQueue('emails');
    }

    /**
     * Call from the registration flow. Sends the Day-1 welcome immediately;
     * days 2..30 are picked up by `onboarding:send-daily`.
     */
    public static function scheduleFor(User $user): void
    {
        if (! config('onboarding.enabled')) {
            return;
        }

        app(LifecycleService::class)->enqueue((int) $user->user_id, 1);
    }

    public function handle(): void
    {
        Log::info('Legacy SendOnboardingEmailJob ignored (replaced by lifecycle system)', [
            'user_id' => $this->userId,
        ]);
    }
}
