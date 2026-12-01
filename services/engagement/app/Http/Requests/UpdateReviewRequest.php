<?php

namespace App\Http\Requests;

class UpdateReviewRequest
{
    public static function rules(): array
    {
        return [
            'body' => ['required', 'string', 'between:10,2000', 'regex:/\S/'],
        ];
    }
}
