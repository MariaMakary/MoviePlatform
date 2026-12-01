<?php

namespace App\Http\Requests;

use App\Models\PrivacySetting;

class UpdatePrivacyRequest
{
    public static function rules(): array
    {
        return array_fill_keys(PrivacySetting::FIELDS, ['required', 'boolean']);
    }
}
