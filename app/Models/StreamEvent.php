<?php

namespace App\Models;

use App\Models\Casts\BinaryUuidCast;
use Illuminate\Database\Eloquent\Model;

class StreamEvent extends Model
{
    protected $fillable = [
        'stream_id',
        'event_data',
        'occurred_at',
    ];

    protected $casts = [
        'event_data' => 'array',
        'occurred_at' => 'datetime',
        'stream_id' => BinaryUuidCast::class,
    ];

    public function stream()
    {
        return $this->belongsTo(Stream::class);
    }

    public function scopeRecent($query, int $limit = 100)
    {
        return $query->orderBy('occurred_at', 'desc')->limit($limit);
    }
}
