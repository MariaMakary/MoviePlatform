<?php

namespace App\Http\Requests;

class FollowStatusRequest
{
    public const MAX_IDS = 100;

    public static function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'max:'.self::MAX_IDS],
            'ids.*' => ['string', 'uuid'],
        ];
    }
}
