<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class SkuModelRule extends Model
{
    use BelongsToUser;

    protected $fillable = ['user_id', 'keyword', 'model', 'sort_order'];
}
