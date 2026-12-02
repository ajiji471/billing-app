<?php

namespace App\Models;

use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    public const STATUSES = ['pending', 'pending_verification', 'success', 'failed'];

    protected $fillable = [
        'invoice_id',
        'method',
        'amount',
        'fee',
        'proof_path',
        'status',
        'submitted_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'fee' => 'integer',
        'submitted_at' => 'datetime',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
