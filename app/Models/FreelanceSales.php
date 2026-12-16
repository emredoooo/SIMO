<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FreelanceSales extends Model
{
    protected $table = 'freelance_sales';

    protected $fillable = ['name', 'phone', 'bank_name', 'bank_account', 'commission_pct', 'is_active', 'notes'];

    protected $casts = [
        'is_active' => 'boolean',
        'commission_pct' => 'float',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'freelance_sales_id');
    }
}
