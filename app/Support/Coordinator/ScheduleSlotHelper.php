<?php

namespace App\Support\Coordinator;

use Illuminate\Support\Carbon;

class ScheduleSlotHelper
{
    public const DAY_ORDER = [
        'Monday'    => 1,
        'Tuesday'   => 2,
        'Wednesday' => 3,
        'Thursday'  => 4,
        'Friday'    => 5,
        'Saturday'  => 6,
    ];

    public const DAY_LABELS = [
        'Monday'    => 'LUN',
        'Tuesday'   => 'MAR',
        'Wednesday' => 'MIE',
        'Thursday'  => 'JUE',
        'Friday'    => 'VIE',
        'Saturday'  => 'SAB',
    ];

    public static function normalizeTime(string $time): string
    {
        $clean = trim($time);
        if (preg_match('/^\d{1,2}:\d{2}$/', $clean)) {
            [$h, $m] = explode(':', $clean);
            return sprintf('%02d:%02d:00', (int) $h, (int) $m);
        }
        if (preg_match('/^\d{1,2}:\d{2}:\d{2}$/', $clean)) {
            [$h, $m, $s] = explode(':', $clean);
            return sprintf('%02d:%02d:%02d', (int) $h, (int) $m, (int) $s);
        }
        return '07:00:00';
    }

    public static function rangesOverlap(string $startA, string $endA, string $startB, string $endB): bool
    {
        return $startA < $endB && $startB < $endA;
    }

    public static function dayOrderIndex(string $day): int
    {
        return self::DAY_ORDER[$day] ?? 99;
    }

    public static function spanishDayOfWeek(Carbon $date): string
    {
        return match ($date->dayOfWeekIso) {
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            7 => 'Domingo',
            default => '',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function findInternalOverlap(array $slots): array
    {
        $errors = [];
        $count = count($slots);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                if ($slots[$i]['day_of_week'] !== $slots[$j]['day_of_week']) {
                    continue;
                }
                if (self::rangesOverlap(
                    $slots[$i]['start_time'], $slots[$i]['end_time'],
                    $slots[$j]['start_time'], $slots[$j]['end_time']
                )) {
                    $errors[] = 'Hay dos bloques que se solapan en el mismo día (' . $slots[$i]['day_of_week'] . ').';
                }
            }
        }
        return array_values(array_unique($errors));
    }
}