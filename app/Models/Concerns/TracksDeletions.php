<?php

namespace App\Models\Concerns;

use App\Models\SyncDeletion;
use Illuminate\Support\Facades\Auth;

trait TracksDeletions
{
    protected static function bootTracksDeletions(): void
    {
        static::deleting(function ($model) {
            try {
                SyncDeletion::create([
                    'user_id' => $model->user_id ?? Auth::id(),
                    'table_name' => $model->getTable(),
                    'record_id' => (int) $model->getKey(),
                    'deleted_at' => now(),
                ]);
            } catch (\Throwable $e) {
                // Jangan gagalkan penghapusan utama jika pencatatan sync gagal.
            }
        });
    }
}
