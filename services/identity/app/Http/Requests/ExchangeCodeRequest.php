<?php

namespace App\Http\Requests;

class ExchangeCodeRequest
{
    public static function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:100'],
        ];
    }
}
