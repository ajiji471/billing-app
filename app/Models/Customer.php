<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    public const STATUSES = ['pending', 'approved', 'active', 'overdue', 'stopped', 'rejected'];

    protected $fillable = [
        'user_id',
        'package_id',
        'phone',
        'address',
        'latitude',
        'longitude',
        'status',
        'approved_at',
        'installed_at',
        'start_date',
        'notes',
        'reject_reason',
        'install_token',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'approved_at' => 'datetime',
        'installed_at' => 'datetime',
        'start_date' => 'date',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }
}
