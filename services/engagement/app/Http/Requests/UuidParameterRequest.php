<?php

namespace App\Http\Requests;

class UuidParameterRequest
{
    public static function rules(string $name): array
    {
        return [
            $name => ['required', 'uuid'],
        ];
    }
}
