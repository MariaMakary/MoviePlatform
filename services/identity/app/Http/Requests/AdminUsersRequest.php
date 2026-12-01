<?php

namespace App\Http\Requests;

class AdminUsersRequest
{
    public static function rules(): array
    {
        return [
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
