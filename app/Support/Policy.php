<?php

namespace App\Support;

use App\Models\AturanKebijakan;
use Illuminate\Support\Facades\Schema;

class Policy
{
    /** @var array<string, AturanKebijakan>|null */
    protected static ?array $cache = null;

    public static function flush(): void
    {
        static::$cache = null;
    }

    protected static function loadAll(): array
    {
        if (static::$cache !== null) {
            return static::$cache;
        }

        if (!Schema::hasTable('aturan_kebijakan')) {
            return static::$cache = [];
        }

        return static::$cache = AturanKebijakan::all()->keyBy('key')->all();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $item = static::loadAll()[$key] ?? null;
        if (!$item || !$item->is_aktif) {
            return $default;
        }

        return match ($item->tipe) {
            'boolean' => in_array(strtolower((string) $item->nilai), ['1', 'true', 'yes', 'on'], true),
            'integer' => (int) $item->nilai,
            default => $item->nilai,
        };
    }

    public static function int(string $key, int $default = 0): int
    {
        return (int) static::get($key, $default);
    }

    public static function time(string $key, string $default = '08:00'): string
    {
        $raw = (string) static::get($key, $default);
        return preg_match('/^\d{2}:\d{2}/', $raw) ? substr($raw, 0, 5) : $default;
    }

    public static function enabled(string $key, bool $default = false): bool
    {
        $item = static::loadAll()[$key] ?? null;
        if (!$item) {
            return $default;
        }
        if (!$item->is_aktif) {
            return false;
        }

        if ($item->tipe === 'boolean') {
            return in_array(strtolower((string) $item->nilai), ['1', 'true', 'yes', 'on'], true);
        }

        return $default ?: true;
    }
}
