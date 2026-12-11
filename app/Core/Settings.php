<?php
namespace App\Core;

class Settings
{
    private static ?array $cache = null;

    public static function all(bool $refresh = false): array
    {
        if (self::$cache === null || $refresh) {
            $rows = Database::query("SELECT setting_key, setting_value FROM system_settings");
            self::$cache = [];
            foreach ($rows as $row) {
                self::$cache[$row['setting_key']] = $row['setting_value'];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return $all[$key] ?? $default;
    }

    public static function getInt(string $key, int $default = 0): int
    {
        $val = self::get($key, null);
        return ($val !== null && is_numeric($val)) ? (int)$val : $default;
    }

    public static function clearCache(): void
    {
        self::$cache = null;
    }
}
