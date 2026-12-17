<?php

namespace App\Services;

use App\Models\Registration;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

class RegistrationPass
{
    public function url(Registration $registration): string
    {
        return url('/admin/pass/'.$registration->reference);
    }

    public function png(Registration $registration): string
    {
        return (new PngWriter)->write(new QrCode(data: $this->url($registration), errorCorrectionLevel: ErrorCorrectionLevel::Medium, size: 320, margin: 24))->getString();
    }
}
