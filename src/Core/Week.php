<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use InvalidArgumentException;

final class Week
{
    /** Return the Monday and Sunday containing an ISO date. */
    public static function range(string $date): array
    {
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$day || $day->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Invalid date');
        }
        $monday = $day->modify('-' . ((int) $day->format('N') - 1) . ' days');
        return [$monday, $monday->modify('+6 days')];
    }
}
