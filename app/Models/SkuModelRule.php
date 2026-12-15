<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\TracksDeletions;
use Illuminate\Database\Eloquent\Model;

class SkuModelRule extends Model
{
    use BelongsToUser, TracksDeletions;

    protected $fillable = ['user_id', 'keyword', 'model', 'sort_order'];
}
