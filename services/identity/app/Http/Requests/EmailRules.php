<?php

namespace App\Http\Requests;

final class EmailRules
{
    public const NO_CONTROL_CHARACTERS = 'not_regex:/[\x00-\x1F\x7F]/';
}
