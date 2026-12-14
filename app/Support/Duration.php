<?php

namespace App\Support;

class Duration
{
    /**
     * 1570 menit -> "1 hari 2 jam", 135 -> "2 jam 15 menit", 40 -> "40 menit".
     */
    public static function human(?int $minutes): string
    {
        if ($minutes === null) {
            return '–';
        }

        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $mins = $minutes % 60;

        return match (true) {
            $days > 0 => trim("{$days} hari".($hours ? " {$hours} jam" : '')),
            $hours > 0 => trim("{$hours} jam".($mins ? " {$mins} menit" : '')),
            default => "{$mins} menit",
        };
    }
}
