<?php

namespace App\Models;

use App\Models\Casts\BinaryUuidCast;
use Illuminate\Database\Eloquent\Model;

class StreamVisual extends Model
{
    protected $fillable = [
        'stream_id',
        'visual_type',
        'config',
        'is_active',
    ];

    protected $casts = [
        'config' => 'array',
        'is_active' => 'boolean',
        'stream_id' => BinaryUuidCast::class,
    ];

    public function stream()
    {
        return $this->belongsTo(Stream::class);
    }
}
