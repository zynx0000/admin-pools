<?php

return [
    'variant' => 1,
    'code_length' => 8,
    'code_alphabet' => 'abcdefghijklmnopqrstuvwxyz0123456789',
    'timezone' => 'Asia/Almaty',
    'seconds_per_question' => 2,
    'login_attempts' => 5,
    'login_lock_seconds' => 60,
    'admin_credentials' => [
        'admin' => ['password' => 'toor', 'role' => 'admin', 'name' => 'Администратор'],
        'analyst' => ['password' => 'an@lyst-2026', 'role' => 'analyst', 'name' => 'Аналитик'],
    ],
];
