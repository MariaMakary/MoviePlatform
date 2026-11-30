<?php

namespace App\Enums;

enum SocialLoginError: string
{
    case Blocked = 'blocked';
    case Cancelled = 'cancelled';
    case NoEmail = 'no_email';
}
