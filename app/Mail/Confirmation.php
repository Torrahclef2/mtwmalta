<?php

namespace App\Mail;

use App\Models\Registration;
use App\Services\RegistrationPass;
use Illuminate\Mail\Mailable;

class Confirmation extends Mailable
{
    public function __construct(public Registration $registration) {}

    public function build()
    {
        return $this->subject('You’re registered — your MTW Malta event pass')
            ->view('emails.confirmation')
            ->text('emails.plain')
            ->with(['qrPng' => app(RegistrationPass::class)->png($this->registration)]);
    }
}
