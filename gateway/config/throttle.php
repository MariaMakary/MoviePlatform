<?php

return [
    'web' => ['attempts' => 300, 'minutes' => 1],

    'login' => ['attempts' => 10, 'minutes' => 1],
    'register' => ['attempts' => 30, 'minutes' => 10],
    'password_forgot' => ['attempts' => 10, 'minutes' => 10],
    'password_reset' => ['attempts' => 10, 'minutes' => 10],
];
