<?php

namespace App\Jobs;

use App\Models\MessageLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** Sends one email in the background and records the result in message_logs. */
class SendLoggedMail implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public $tries = 3;

    public $backoff = [60, 300];

    private $log;
    private $mailable;

    public function __construct(MessageLog $log, Mailable $mailable)
    {
        $this->log = $log;
        $this->mailable = $mailable;
    }

    public static function queueFor(string $recipient, Mailable $mailable, string $template, ?Model $related = null): void
    {
        $log = MessageLog::create([
            'channel' => 'email',
            'template' => $template,
            'recipient' => $recipient,
            'related_type' => $related ? $related->getMorphClass() : null,
            'related_id' => $related ? $related->getKey() : null,
        ]);
        try {
            self::dispatch($log, $mailable);
        } catch (Throwable $e) {
            // With the "sync" queue a mail failure surfaces here; it must not lose the enquiry.
            report($e);
        }
    }

    public function handle()
    {
        Mail::to($this->log->recipient)->send($this->mailable);
        $this->log->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
    }

    public function failed(Throwable $e)
    {
        $this->log->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 1000)]);
    }
}
