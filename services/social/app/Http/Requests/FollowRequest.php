<?php

namespace App\Http\Requests;

class FollowRequest
{
    public static function rules(): array
    {
        return [
            'user_id' => ['required', 'uuid'],
        ];
    }
}
