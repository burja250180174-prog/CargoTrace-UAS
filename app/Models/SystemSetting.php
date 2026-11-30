<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['setting_key', 'setting_value', 'description'])]
class SystemSetting extends Model
{
    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            $value = Cache::remember("cargotrace.setting.{$key}", now()->addMinutes(60), function () use ($key): mixed {
                return static::query()->where('setting_key', $key)->value('setting_value');
            });

            return $value ?? $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, string $value, ?string $description = null): self
    {
        $setting = static::query()->updateOrCreate(
            ['setting_key' => $key],
            [
                'setting_value' => $value,
                'description' => $description,
            ]
        );

        Cache::forget("cargotrace.setting.{$key}");

        return $setting;
    }
}
