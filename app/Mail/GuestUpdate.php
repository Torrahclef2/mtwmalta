<?php

namespace App\Mail;

use App\Models\GuestEmail;
use App\Models\Registration;
use Illuminate\Mail\Mailable;

class GuestUpdate extends Mailable
{
    public function __construct(public GuestEmail $campaign, public Registration $registration) {}

    public function build()
    {
        return $this->subject($this->campaign->subject)->view('emails.update')->text('emails.update-plain');
    }
}
