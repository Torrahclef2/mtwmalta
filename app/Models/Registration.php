<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    protected $fillable = ['reference', 'first_name', 'last_name', 'email', 'phone', 'country', 'attendees', 'church', 'note'];

    protected function casts(): array
    {
        return ['checked_in_at' => 'datetime'];
    }
}
