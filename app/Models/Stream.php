<?php

namespace App\Models;

use App\Models\Casts\UuidCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

class Stream extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'capabilities',
        'settings',
        'is_public',
    ];

    protected $casts = [
        'capabilities' => 'array',
        'settings' => 'array',
        'is_public' => 'boolean',
        'id' => UuidCast::class,
        'tenant_id' => UuidCast::class,
    ];

    public $incrementing = false;

    protected $keyType = 'string';

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Stream $stream) {
            if (empty($stream->id)) {
                $stream->id = Uuid::uuid7();
            }
            if (empty($stream->slug)) {
                $stream->slug = Str::slug($stream->name);
            }
        });
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function visuals()
    {
        return $this->hasMany(StreamVisual::class);
    }

    public function events()
    {
        return $this->hasMany(StreamEvent::class);
    }

    public function stats()
    {
        return $this->hasOne(StreamStats::class);
    }
}
