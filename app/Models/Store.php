<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\TracksDeletions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    use BelongsToUser, HasFactory, TracksDeletions;

    protected $fillable = [
        'user_id',
        'name',
        'bigseller_name',
        'ads_name',
        'slug',
        'keywords',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public static function defaults(): array
    {
        return [
            ['name' => 'Collection', 'bigseller_name' => 'Collection', 'ads_name' => 'al_dzaky', 'slug' => 'collection', 'keywords' => 'coll,colection,collection', 'sort_order' => 1],
            ['name' => 'Clothes', 'bigseller_name' => 'Clothes', 'ads_name' => 'al.dzaky', 'slug' => 'clothes', 'keywords' => 'cloth,clothes', 'sort_order' => 2],
            ['name' => 'H&H', 'bigseller_name' => 'H&H', 'ads_name' => '_dzaky', 'slug' => 'hh', 'keywords' => 'h&h,h & h,hnh', 'sort_order' => 3],
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function adRecords(): HasMany
    {
        return $this->hasMany(AdRecord::class);
    }

    public static function mapFor(int $userId)
    {
        return static::query()
            ->withoutGlobalScope('user')
            ->where('user_id', $userId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'bigseller_name', 'ads_name', 'slug', 'keywords', 'sort_order']);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function orderTerms(): array
    {
        return $this->termsFor([$this->bigseller_name]);
    }

    public function adsTerms(): array
    {
        return $this->termsFor([$this->ads_name]);
    }

    private function termsFor(array $primary): array
    {
        $values = array_merge($primary, [$this->name], explode(',', (string) $this->keywords));
        $terms = [];

        foreach ($values as $value) {
            $term = strtolower(trim((string) $value));

            if ($term !== '') {
                $terms[$term] = true;
            }
        }

        return array_keys($terms);
    }

    public static function resolveIdFromMap(iterable $stores, ?string $name, string $mode = 'order'): ?int
    {
        $name = strtolower(trim((string) $name));

        if ($name === '') {
            return null;
        }

        foreach ($stores as $store) {
            $terms = $mode === 'ads' ? $store->adsTerms() : $store->orderTerms();

            foreach ($terms as $term) {
                if (str_contains($name, $term)) {
                    return (int) $store->id;
                }
            }
        }

        return null;
    }

    public static function resolveId(int $userId, ?string $name, string $mode = 'order'): ?int
    {
        return static::resolveIdFromMap(static::mapFor($userId), $name, $mode);
    }
}
