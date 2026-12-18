<?php

namespace App\Jobs;

use App\Mail\GuestUpdate;
use App\Models\GuestEmailRecipient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendGuestUpdate implements ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public $backoff = 60;

    public function __construct(public int $recipientId) {}

    public function handle(): void
    {
        $r = GuestEmailRecipient::with(['campaign', 'registration'])->find($this->recipientId);
        if (! $r || $r->status === 'sent') {
            return;
        }Mail::to($r->registration->email)->send(new GuestUpdate($r->campaign, $r->registration));
        $r->update(['status' => 'sent']);
    }

    public function failed(?\Throwable $e): void
    {
        GuestEmailRecipient::whereKey($this->recipientId)->update(['status' => 'failed']);
        Log::error('Guest update failed', ['recipient_id' => $this->recipientId]);
    }
}
