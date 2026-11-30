<?php

namespace App\Http\Requests;

class SocialRedirectRequest
{
    public const NONCE = ['required', 'string', 'regex:/^[A-Za-z0-9]{32,100}$/'];

    public static function rules(): array
    {
        return [
            'nonce' => self::NONCE,
        ];
    }
}
