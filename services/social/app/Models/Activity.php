<?php

namespace App\Models;

use App\Enums\ActivityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = ['event_id', 'user_id', 'type', 'subject_id', 'movie_id', 'data', 'created_at'];

    protected $casts = [
        'type' => ActivityType::class,
        'data' => 'array',
        'created_at' => 'datetime',
        'author_blocked' => 'boolean',
    ];

    public function scopeAuthorNotBlocked(Builder $query): Builder
    {
        return $query->where('activities.author_blocked', false);
    }

    public function scopeAllowedByPrivacy(Builder $query): Builder
    {
        return $query->select('activities.*')
            ->leftJoin('privacy_settings', 'privacy_settings.user_id', '=', 'activities.user_id')
            ->where(function (Builder $allowed) {
                foreach (ActivityType::cases() as $type) {
                    $allowed->orWhere(fn (Builder $query) => $query
                        ->where('activities.type', $type->value)
                        ->whereRaw('coalesce(privacy_settings.'.$type->privacyField().', true)'));
                }
            });
    }

    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('activities.created_at')->orderByDesc('activities.id');
    }
}
