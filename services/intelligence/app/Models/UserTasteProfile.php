<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserTasteProfile extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'genre_weights', 'people_weights', 'seen_movie_ids', 'favorite_genre_ids'];

    protected $casts = [
        'genre_weights' => 'array',
        'people_weights' => 'array',
        'seen_movie_ids' => 'array',
        'favorite_genre_ids' => 'array',
    ];

    protected $attributes = [
        'genre_weights' => '{}',
        'people_weights' => '{}',
        'seen_movie_ids' => '{}',
        'favorite_genre_ids' => '[]',
    ];
}
