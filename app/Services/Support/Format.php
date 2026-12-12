<?php

namespace App\Services\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;

class Format
{
    public static function bytes(float|int|null $bytes): string
    {
        $bytes = (float) $bytes;
        if ($bytes <= 0) {
            return '—';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $i = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return number_format($bytes / (1024 ** $i), $i >= 3 ? 1 : 0).' '.$units[$i];
    }

    public static function ago(?Carbon $date): string
    {
        return $date ? $date->locale(app()->getLocale())->diffForHumans() : '—';
    }

    /** "00:12:34" or "1.02:03:04" (days.hh:mm:ss) as the *arr apps send it, shortened. */
    public static function timeleft(?string $t): string
    {
        if (! $t) {
            return '—';
        }
        if (preg_match('/^(?:(\d+)\.)?(\d+):(\d+):(\d+)/', $t, $m)) {
            $d = (int) $m[1];
            $h = (int) $m[2];
            $min = (int) $m[3];

            return $d ? "{$d}d {$h}h" : ($h ? "{$h}h {$min}m" : "{$min}m");
        }

        return $t;
    }

    /** Translation of "<group>.<key>" when there is one, else the key itself. */
    public static function label(string $group, string $key): string
    {
        return Lang::has("{$group}.{$key}") ? __("{$group}.{$key}") : $key;
    }
}
