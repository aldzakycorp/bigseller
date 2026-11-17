<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::created(function (User $user) {
            static::createDefaultStores($user);
        });
    }

    public static function createDefaultStores(User $user): void
    {
        foreach (Store::defaults() as $store) {
            Store::query()
                ->withoutGlobalScope('user')
                ->firstOrCreate(
                    ['user_id' => $user->id, 'slug' => $store['slug']],
                    $store + ['user_id' => $user->id]
                );
        }
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function adRecords(): HasMany
    {
        return $this->hasMany(AdRecord::class);
    }

    public function hppEntries(): HasMany
    {
        return $this->hasMany(HppEntry::class);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];
}
