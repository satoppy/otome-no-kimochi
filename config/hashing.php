<?php

return [
    // Argon2id supports the full 12–64 character password range, including Unicode.
    'driver' => 'argon2id',

    'argon' => [
        'memory' => env('ARGON_MEMORY', 65536),
        'threads' => 1,
        'time' => env('ARGON_TIME', 4),
        'verify' => true,
    ],

    'rehash_on_login' => true,
];
