<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * Queued plain-text/HTML mail (v5). Replaces synchronous Mail::raw() calls
 * in controllers so a slow SMTP server never blocks checkout/contact/quote.
 *
 *   SendQueuedMail::dispatch($to, $subject, $body)->onQueue('mail');
 *
 * With QUEUE_CONNECTION=sync (default on shared hosting) it still runs
 * inline, so behaviour is unchanged until a worker is configured.
 * Recipients/subject are validated here as a last line of defence.
 */
class SendQueuedMail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    /** @var array<int,int> seconds between retries */
    public array $backoff = [30, 120, 600];

    /** @param string|array<int,string> $to */
    public function __construct(
        public string|array $to,
        public string $subject,
        public string $body,
        public bool $isHtml = false,
        public ?string $replyTo = null,
    ) {
        $this->onQueue('mail');
    }

    public function handle(): void
    {
        $recipients = array_values(array_filter(
            array_map(fn ($e) => trim((string) $e), (array) $this->to),
            fn (string $e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false,
        ));
        if ($recipients === []) return;

        // Strip CR/LF so a crafted subject can never inject mail headers.
        $subject = trim(preg_replace('/[\r\n]+/', ' ', $this->subject) ?? '');
        $replyTo = $this->replyTo && filter_var($this->replyTo, FILTER_VALIDATE_EMAIL)
            ? $this->replyTo : null;

        Mail::raw($this->body, function ($message) use ($recipients, $subject, $replyTo): void {
            $message->to($recipients)->subject($subject !== '' ? $subject : 'پیام سایت');
            if ($replyTo) $message->replyTo($replyTo);
            if ($this->isHtml) {
                $message->html($this->body);
            }
        });
    }
}
