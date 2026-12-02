<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
class UserWorkSession extends Model
{
    protected $fillable = [
        'user_id',
        'started_at',
        'ended_at',
        'start_latitude',
        'start_longitude',
        'end_latitude',
        'end_longitude',
    ];

    protected $casts = [
        'started_at'       => 'datetime',
        'ended_at'         => 'datetime',
        'start_latitude'   => 'float',
        'start_longitude'  => 'float',
        'end_latitude'     => 'float',
        'end_longitude'    => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(
            UserLocationHistory::class,
            'user_work_session_id'
        );
    }

    public function latestLocation(): HasOne
    {
        return $this->hasOne(
            UserLocationHistory::class,
            'user_work_session_id'
        )->latestOfMany('recorded_at');
    }
}