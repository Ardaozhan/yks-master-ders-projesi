<?php

declare(strict_types=1);

$r = new App\Core\Router('/app');
$r->add('GET', '/test', ['Example', 'index'], []);
check($r->match('GET', '/app/test?q=x') !== null, 'route and query');
check($r->match('GET', '/app/missing') === null, 'unknown route');
check($r->match('POST', '/app/test') === null, 'method mismatch');
check($r->match('GET', '/application/test') === null, 'base path boundary');
$r->add('GET', '/api/plans/{id}', ['Example', 'show']);
$r->add('DELETE', '/api/plans/{id}', ['Example', 'delete']);
check(($r->match('GET', '/app/api/plans/42')['params'] ?? []) === [42], 'numeric route parameter');
check($r->match('GET', '/app/api/plans/abc') === null, 'reject nonnumeric route parameter');
check($r->allowedMethods('/app/api/plans/42') === ['GET', 'DELETE'], 'allowed methods for parameter route');
