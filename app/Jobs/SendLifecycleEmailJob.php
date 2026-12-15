<?php

namespace App\Jobs;

use App\Models\EmailSequence;
use App\Models\User;
use App\Services\EmailService;
use App\Services\LifecycleService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SendLifecycleEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;
    public array $backoff = [30, 120, 300];

    public function __construct(public int $sequenceId)
    {
        $this->onQueue('emails');
    }

    public function handle(EmailService $mail, LifecycleService $life): void
    {
        // Atomic claim: only one worker can ever send this row.
        $claimed = EmailSequence::where('id', $this->sequenceId)
            ->where('status', EmailSequence::STATUS_PENDING)
            ->update(['status' => EmailSequence::STATUS_SENDING]);

        if (! $claimed) {
            return;
        }

        $seq  = EmailSequence::findOrFail($this->sequenceId);
        $user = User::find($seq->user_id);

        if (! $user || ! $user->email || $user->email_unsubscribed_at) {
            $this->finish($seq, EmailSequence::STATUS_SKIPPED, 'User missing, has no email, or unsubscribed');

            return;
        }

        try {
            $stage = $seq->day_number === 1
                ? LifecycleService::STAGE_WELCOME
                : $life->resolveStage($user);

            $template = $life->pickTemplate($user, $stage, (int) $seq->day_number);

            if (! $template) {
                $this->finish($seq, EmailSequence::STATUS_SKIPPED, "No template left for stage {$stage}", $stage);

                return;
            }

            $seq->token ??= Str::random(40);
            $seq->fill(['stage' => $stage, 'type' => $template['key']])->save();

            $unsubscribeUrl = $life->unsubscribeUrl($user);

            $mail->send(
                to: $user->email,
                toName: trim($user->first_name . ' ' . $user->last_name),
                subject: str_replace('{first_name}', (string) $user->first_name, $template['subject']),
                view: $template['view'],
                data: [
                    'user'           => $user,
                    'content'        => $template['content'] ?? [],
                    'unsubscribeUrl' => $unsubscribeUrl,
                ],
                trackingToken: $seq->token,
                unsubscribeUrl: $unsubscribeUrl,
            );

            $seq->update([
                'status'  => EmailSequence::STATUS_SENT,
                'sent_at' => now(),
                'error'   => null,
            ]);
        } catch (Throwable $e) {
            // Release the claim so the retry can pick it up again.
            EmailSequence::where('id', $this->sequenceId)
                ->update(['status' => EmailSequence::STATUS_PENDING]);

            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('SendLifecycleEmailJob failed', [
            'sequence_id' => $this->sequenceId,
            'error'       => $exception->getMessage(),
        ]);

        EmailSequence::where('id', $this->sequenceId)->update([
            'status' => EmailSequence::STATUS_FAILED,
            'error'  => mb_substr($exception->getMessage(), 0, 1000),
        ]);
    }

    protected function finish(EmailSequence $seq, string $status, string $reason, ?string $stage = null): void
    {
        $seq->update(array_filter([
            'status' => $status,
            'error'  => $reason,
            'stage'  => $stage,
        ], fn ($v) => $v !== null));
    }
}
