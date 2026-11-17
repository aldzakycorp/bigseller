<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Setting extends Model
{
    use BelongsToUser;

    protected $fillable = ['user_id', 'key', 'value'];

    public static function get(string $key, $default = null)
    {
        return static::getFor(Auth::id(), $key, $default);
    }

    public static function getFor(?int $userId, string $key, $default = null)
    {
        $row = static::query()
            ->withoutGlobalScope('user')
            ->where('key', $key)
            ->when(
                $userId !== null,
                fn ($query) => $query->where('user_id', $userId),
                fn ($query) => $query->whereNull('user_id')
            )
            ->first();

        return $row ? $row->value : $default;
    }

    public static function put(string $key, $value): void
    {
        static::putFor(Auth::id(), $key, $value);
    }

    public static function putFor(?int $userId, string $key, $value): void
    {
        static::query()
            ->withoutGlobalScope('user')
            ->updateOrCreate(
                ['user_id' => $userId, 'key' => $key],
                ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]
            );
    }

    public static function bool(string $key, bool $default = false): bool
    {
        return static::boolFor(Auth::id(), $key, $default);
    }

    public static function boolFor(?int $userId, string $key, bool $default = false): bool
    {
        $value = static::getFor($userId, $key, $default ? '1' : '0');

        return $value === '1' || $value === true || $value === 1;
    }
}
