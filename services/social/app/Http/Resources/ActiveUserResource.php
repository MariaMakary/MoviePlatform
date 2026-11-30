<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ActiveUserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'user_id' => $this->resource['user_id'],
            'activities' => $this->resource['activities'],
        ];
    }
}
