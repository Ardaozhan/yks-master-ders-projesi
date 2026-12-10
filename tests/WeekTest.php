<?php

declare(strict_types=1);

[$start, $end] = App\Core\Week::range('2026-12-31');
check($start->format('Y-m-d') === '2026-12-28', 'week Monday year boundary');
check($end->format('Y-m-d') === '2027-01-03', 'week Sunday year boundary');
check($start->format('o-W') === '2026-53', 'ISO week across year');
