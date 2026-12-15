<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncDeletion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'table_name',
        'record_id',
        'deleted_at',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];
}
