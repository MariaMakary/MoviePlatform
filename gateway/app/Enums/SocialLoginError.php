<?php

namespace App\Enums;

enum SocialLoginError: string
{
    case Blocked = 'blocked';
    case Cancelled = 'cancelled';
    case NoEmail = 'no_email';
    case Expired = 'expired';

    public function message(): string
    {
        return match ($this) {
            self::Blocked => 'Your account is blocked.',
            self::Cancelled => 'Sign-in was cancelled. Try again, or log in with your email.',
            self::NoEmail => "We couldn't get a verified email from that account. Verify your email there, or sign up with email.",
            self::Expired => 'That sign-in took too long. Please try again.',
        };
    }
}
