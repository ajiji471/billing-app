<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rating extends Model
{
    protected $fillable = [
        'customer_id',
        'invoice_id',
        'score',
        'comment',
    ];

    protected $casts = [
        'score' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return array{this_month_avg: ?float, this_month_count: int, overall_avg: ?float, overall_count: int}
     */
    public static function summary(): array
    {
        $month = static::query()
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->selectRaw('avg(score) as avg_score, count(*) as total')
            ->first();

        $overall = static::query()
            ->selectRaw('avg(score) as avg_score, count(*) as total')
            ->first();

        return [
            'this_month_avg' => $month?->avg_score !== null ? round((float) $month->avg_score, 1) : null,
            'this_month_count' => (int) ($month->total ?? 0),
            'overall_avg' => $overall?->avg_score !== null ? round((float) $overall->avg_score, 1) : null,
            'overall_count' => (int) ($overall->total ?? 0),
        ];
    }
}
