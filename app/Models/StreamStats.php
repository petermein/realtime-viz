<?php

namespace App\Models;

use App\Models\Casts\BinaryUuidCast;
use Illuminate\Database\Eloquent\Model;

class StreamStats extends Model
{
    protected $fillable = [
        'stream_id',
        'event_count',
        'last_event_at',
        'aggregate_stats',
    ];

    protected $casts = [
        'last_event_at' => 'datetime',
        'aggregate_stats' => 'array',
        'stream_id' => BinaryUuidCast::class,
    ];

    public function stream()
    {
        return $this->belongsTo(Stream::class);
    }
}
