<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    public static function get(string $key, mixed $default = null): mixed
    {
        return cache()->rememberForever("setting.{$key}", function () use ($key, $default) {
            $value = static::where('key', $key)->value('value');
            return $value ?? $default;
        });
    }

    public static function set(string $key, mixed $value, string $group = 'general'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );
        cache()->forget("setting.{$key}");
    }

    public static function allGrouped(): array
    {
        return static::all()->groupBy('group')->toArray();
    }
}