<?php

return [
    'login' => ['attempts' => 5, 'minutes' => 1, 'by' => 'email', 'clear_on_success' => true],
    'register' => ['attempts' => 5, 'minutes' => 10, 'by' => 'email', 'clear_on_success' => false],
    'password_forgot' => ['attempts' => 3, 'minutes' => 10, 'by' => 'email', 'clear_on_success' => false],
    'password_reset' => ['attempts' => 5, 'minutes' => 10, 'by' => 'email', 'clear_on_success' => true],
];
