<?php

namespace App\Support;

use Illuminate\Http\Request;

class Money
{
    public static function clean(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map([self::class, 'clean'], $value);
        }

        if ($value === null || $value === '') {
            return $value;
        }

        $str = trim((string) $value);
        $isNegative = str_starts_with($str, '-');
        $digits = preg_replace('/[^0-9]/', '', $str);

        if ($digits === '') {
            return $value;
        }

        return ($isNegative ? '-' : '') . $digits;
    }

    public static function cleanRequest(Request $request, array $keys): void
    {
        $merged = [];
        foreach ($keys as $key) {
            if ($request->has($key)) {
                $merged[$key] = self::clean($request->input($key));
            }
        }

        if ($merged) {
            $request->merge($merged);
        }
    }
}
