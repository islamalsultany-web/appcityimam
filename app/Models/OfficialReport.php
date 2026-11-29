<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfficialReport extends Model
{
    protected $hidden = ['guest_key'];

    protected $fillable = ['title', 'division', 'unit', 'frequency', 'starts_on', 'ends_on', 'content'];

    protected function casts(): array
    {
        return ['content' => 'array', 'starts_on' => 'date', 'ends_on' => 'date'];
    }
}
