<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Réglage de la plateforme modifiable depuis l'admin. */
class Setting extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever("setting.{$key}", fn () => static::where('key', $key)->first()?->value) ?? $default;
    }

    public static function put(string $key, mixed $value, ?string $description = null): void
    {
        static::updateOrCreate(['key' => $key], array_filter(['value' => $value, 'description' => $description], fn ($v) => $v !== null));
        Cache::forget("setting.{$key}");
    }

    protected static function booted(): void
    {
        static::saved(fn (self $s) => Cache::forget("setting.{$s->key}"));
    }
}
