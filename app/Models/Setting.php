<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'label',
        'type',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('kopi_settings_map'));
        static::deleted(fn () => Cache::forget('kopi_settings_map'));
    }

    /**
     * @return array<string, string|null>
     */
    public static function allCached(): array
    {
        return Cache::rememberForever('kopi_settings_map', function (): array {
            return static::query()->pluck('value', 'key')->all();
        });
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $map = static::allCached();

        return array_key_exists($key, $map) && $map[$key] !== null && $map[$key] !== ''
            ? $map[$key]
            : $default;
    }

    public static function setValue(string $key, ?string $value, string $group = 'general', ?string $label = null, string $type = 'text'): static
    {
        $record = static::query()->firstOrNew(['key' => $key]);
        $record->value = $value;
        $record->group = $record->exists ? $record->group : $group;
        if ($label !== null) {
            $record->label = $label;
        }
        $record->type = $record->exists ? $record->type : $type;
        $record->save();

        return $record;
    }
}
