<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionPayout extends Model
{
    protected $fillable = [
        'recipient_type', 'recipient_id', 'period_month', 'gross_amount',
        'bonus_amount', 'deduction_amount', 'net_paid', 'paid_by', 'notes', 'paid_at',
    ];

    protected $casts = ['paid_at' => 'datetime'];

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
