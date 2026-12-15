<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\TracksDeletions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HppEntry extends Model
{
    use BelongsToUser, HasFactory, TracksDeletions;

    protected $fillable = [
        'user_id',
        'model',
        'size',
        'hpp',
    ];

    protected $casts = [
        'hpp' => 'float',
    ];
}
