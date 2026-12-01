<?php

namespace App\Http\Requests;

final class PasswordRules
{
    public const MAX_LENGTH = 72;

    public const NEW = ['required', 'string', 'min:8', 'max:'.self::MAX_LENGTH, 'confirmed'];

    public const MAX_CHECKED_LENGTH = 255;
}
