<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Follow extends Model
{
    public const UPDATED_AT = null;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = ['follower_id', 'following_id', 'created_at'];

    public function scopeFollowersOf(Builder $query, string $userId): Builder
    {
        return $query->where('following_id', $userId);
    }

    public function scopeFollowedBy(Builder $query, string $userId): Builder
    {
        return $query->where('follower_id', $userId);
    }
}
