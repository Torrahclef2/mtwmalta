<?php

namespace App\Jobs;

use App\Mail\Confirmation;
use App\Models\Registration;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendConfirmation implements ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public function __construct(public int $registrationId) {}

    public function handle(): void
    {
        $r = Registration::findOrFail($this->registrationId);
        Mail::to($r->email)->send(new Confirmation($r));
        $r->forceFill(['email_status' => 'sent'])->save();
    }

    public function failed(?\Throwable $e): void
    {
        Registration::whereKey($this->registrationId)->update(['email_status' => 'failed']);
        Log::error('MTW confirmation failed', ['registration_id' => $this->registrationId]);
    }
}
