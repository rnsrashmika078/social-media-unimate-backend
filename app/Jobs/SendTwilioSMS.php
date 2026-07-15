<?php
namespace App\Jobs;
use App\Services\TwilioService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class SendTwilioSMS implements ShouldQueue
{
    use Dispatchable, Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected string $to,
        protected string $message
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(TwilioService $twilio): void
    {
        $twilio->sendSMS($this->to, $this->message);
    }
}
