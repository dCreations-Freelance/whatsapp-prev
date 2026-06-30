<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Days
{
    public const KEYS = [
        'monday',
        'tuesday',
        'wednesday',
        'thursday',
        'friday',
        'saturday',
        'sunday',
    ];

    /**
     * @return array<string, string>
     */
    public static function map(): array
    {
        return (array) config('preventa.days', [
            'monday' => 'Lunes',
            'tuesday' => 'Martes',
            'wednesday' => 'Miercoles',
            'thursday' => 'Jueves',
            'friday' => 'Viernes',
            'saturday' => 'Sabado',
            'sunday' => 'Domingo',
        ]);
    }

    public static function label(string $key): string
    {
        return self::map()[$key] ?? ucfirst($key);
    }

    public static function currentKey(): string
    {
        return strtolower(Carbon::now()->format('l'));
    }

    public static function currentLabel(): string
    {
        return self::label(self::currentKey());
    }

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::map());
    }
}
