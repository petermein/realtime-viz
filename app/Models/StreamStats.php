<?php

namespace App\Models;

use App\Models\Casts\UuidCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StreamStats extends Model
{
    use HasFactory;

    protected $table = 'projections_stream_stats';

    protected $fillable = [
        'stream_id',
        'event_count',
        'last_event_at',
        'aggregate_stats',
    ];

    protected $casts = [
        'last_event_at' => 'datetime',
        'aggregate_stats' => 'array',
        'stream_id' => UuidCast::class,
    ];

    public function stream()
    {
        return $this->belongsTo(Stream::class);
    }
}
