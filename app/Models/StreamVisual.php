<?php

namespace App\Models;

use App\Models\Casts\UuidCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StreamVisual extends Model
{
    use HasFactory;

    protected $fillable = [
        'stream_id',
        'visual_type',
        'config',
        'is_active',
    ];

    protected $casts = [
        'config' => 'array',
        'is_active' => 'boolean',
        'stream_id' => UuidCast::class,
    ];

    public function stream()
    {
        return $this->belongsTo(Stream::class);
    }
}
