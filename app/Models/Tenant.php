<?php

namespace App\Models;

use App\Models\Casts\UuidCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

class Tenant extends Model
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'api_token',
        'settings',
    ];

    protected $casts = [
        'settings' => 'array',
        'id' => UuidCast::class,
    ];

    public $incrementing = false;

    protected $keyType = 'string';

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Tenant $tenant) {
            if (empty($tenant->id)) {
                $tenant->id = Uuid::uuid7();
            }
            if (empty($tenant->api_token)) {
                $tenant->api_token = Str::random(64);
            }
        });
    }

    public function streams()
    {
        return $this->hasMany(Stream::class);
    }
}
