<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaLog extends Model
{
    protected $fillable = ['recipient_type', 'recipient_id', 'phone', 'message_type', 'message', 'status', 'error_message', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];
}
