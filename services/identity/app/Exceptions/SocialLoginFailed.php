<?php

namespace App\Exceptions;

use App\Enums\SocialLoginError;
use RuntimeException;

class SocialLoginFailed extends RuntimeException
{
    public function __construct(public readonly SocialLoginError $error)
    {
        parent::__construct("Social login failed: {$error->value}.");
    }
}
