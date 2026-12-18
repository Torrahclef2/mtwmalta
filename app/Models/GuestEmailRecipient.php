<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestEmailRecipient extends Model
{
    protected $guarded = ['id'];

    public function campaign()
    {
        return $this->belongsTo(GuestEmail::class, 'guest_email_id');
    }

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }
}
