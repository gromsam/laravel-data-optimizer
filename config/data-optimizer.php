<?php

return [
    'database' => [
        'drivers' => ['mysql', 'pgsql'],
    ],
    'partition' => [
        'future_periods' => 3,
        'column' => 'created_at',
        'tables' => [],
    ],
];
