<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminInvoiceMailLog extends Model
{
    protected $fillable = [
        'invoice_number',
        'order_number',
        'from_address',
        'from_name',
        'recipient',
        'intended_recipient',
        'external_delivery_enabled',
        'actor',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'external_delivery_enabled' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }
}
