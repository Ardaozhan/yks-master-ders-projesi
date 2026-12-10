<?php

declare(strict_types=1);

check(App\Core\Like::escape('a\\b%c_d') === 'a\\\\b\\%c\\_d', 'LIKE escape special characters');
check(App\Core\Like::escape('Türkçe') === 'Türkçe', 'LIKE preserves ordinary text');
