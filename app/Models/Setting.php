<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property string $group
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Setting extends Model
{
    public const CACHE_KEY = 'sewaalat.settings.all';

    protected $table = 'settings';

    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    /**
     * Retrieve a cached setting value by key with fallback default.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = self::getAllCached();

        return array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== ''
            ? $all[$key]
            : $default;
    }

    /**
     * Retrieve all settings as key => value map from cache.
     *
     * @return array<string, string|null>
     */
    public static function getAllCached(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            /** @var array<string, string|null> $cached */
            $cached = Cache::remember(self::CACHE_KEY, 3600, static function (): array {
                return self::query()->pluck('value', 'key')->all();
            });

            return $cached;
        } catch (\Throwable) {
            return [];
        }
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
