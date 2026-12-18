<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestEmail extends Model
{
    protected $fillable = ['user_id', 'subject', 'message'];

    protected function casts(): array
    {
        return ['queued_at' => 'datetime'];
    }

    public function recipients()
    {
        return $this->hasMany(GuestEmailRecipient::class);
    }
}
