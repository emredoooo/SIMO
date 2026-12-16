<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'invoice_no', 'warehouse_id', 'customer_id', 'cashier_id', 'examiner_id', 'facet_worker_id',
        'freelance_sales_id', 'order_status', 'payment_scheme', 'payment_status',
        'subtotal_patokan', 'subtotal_deal', 'discount_type', 'discount_amount', 'total_deal',
        'total_hpp', 'nego_surplus', 'paid_amount', 'sales_commission_amount',
        'exam_commission_amount', 'facet_commission_amount', 'sales_notified_wa',
        'estimated_ready_date', 'notes', 'paid_at', 'completed_at',
    ];

    protected $casts = [
        'sales_notified_wa' => 'boolean',
        'estimated_ready_date' => 'date',
        'paid_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function examiner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examiner_id');
    }

    public function facetWorker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'facet_worker_id');
    }

    public function freelanceSales(): BelongsTo
    {
        return $this->belongsTo(FreelanceSales::class, 'freelance_sales_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
    }

    public function remainingBalance(): int
    {
        return max(0, (int) $this->total_deal - (int) $this->paid_amount);
    }
}
