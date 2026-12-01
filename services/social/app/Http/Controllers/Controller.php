<?php

namespace App\Http\Controllers;

use App\Http\Requests\FollowRequest;
use Illuminate\Support\Facades\Validator;
use Laravel\Lumen\Routing\Controller as BaseController;

class Controller extends BaseController
{
    protected function validUserId(string $userId): string
    {
        return Validator::make(['user_id' => $userId], FollowRequest::rules())->validate()['user_id'];
    }
}
