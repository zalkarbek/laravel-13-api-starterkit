<?php

return [
    'guard' => [],
    'expiration' => (int) env('SANCTUM_TOKEN_TTL', 43200),
];
