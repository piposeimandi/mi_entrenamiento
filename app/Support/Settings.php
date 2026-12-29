<?php

namespace App\Support;

use App\Models\Setting;

class Settings
{
    public static function get(string $group, string $key, mixed $default = null): mixed
    {
        $setting = Setting::query()
            ->where('group', $group)
            ->where('key', $key)
            ->first();

        return $setting?->value ?? $default;
    }

    public static function set(string $group, string $key, mixed $value, bool $encrypted = false): Setting
    {
        $setting = Setting::query()->firstOrNew([
            'group' => $group,
            'key' => $key,
        ]);

        $setting->is_encrypted = $encrypted;
        $setting->value = $value;
        $setting->save();

        return $setting;
    }

    /**
     * @return array<string, mixed>
     */
    public static function group(string $group): array
    {
        return Setting::query()
            ->where('group', $group)
            ->get()
            ->mapWithKeys(fn (Setting $setting): array => [$setting->key => $setting->value])
            ->all();
    }
}
