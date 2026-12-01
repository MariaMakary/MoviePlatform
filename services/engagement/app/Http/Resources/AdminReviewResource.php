<?php

namespace App\Http\Resources;

class AdminReviewResource extends ReviewResource
{
    public function toArray($request): array
    {
        return [
            ...parent::toArray($request),
            'is_hidden' => $this->is_hidden,
            'author_blocked' => $this->author_blocked,
        ];
    }
}
