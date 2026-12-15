<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\TracksDeletions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdRecord extends Model
{
    use BelongsToUser, HasFactory, TracksDeletions;

    protected $fillable = [
        'user_id',
        'store_id',
        'store',
        'source_file',
        'date',
        'campaign_name',
        'views',
        'clicks',
        'sold',
        'gmv',
        'cost',
    ];

    protected $casts = [
        'views' => 'integer',
        'clicks' => 'integer',
        'sold' => 'integer',
        'gmv' => 'float',
        'cost' => 'float',
    ];

    public function storeModel(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }
}
