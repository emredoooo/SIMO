<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prescription extends Model
{
    protected $fillable = [
        'order_id', 'customer_id', 'od_sph', 'od_cyl', 'od_axis', 'od_add',
        'os_sph', 'os_cyl', 'os_axis', 'os_add', 'pd', 'prisma', 'notes',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
