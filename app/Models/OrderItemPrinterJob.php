<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItemPrinterJob extends Model
{
    protected $fillable = [
        'order_item_id',
        'printer_id',
        'printer_name',
        'ip_address',
        'port',
        'paper_width_mm',
        'status',
        'attempts',
        'last_error',
        'last_attempt_at',
        'printed_at',
    ];

    protected function casts(): array
    {
        return [
            'printer_id' => 'integer',
            'port' => 'integer',
            'paper_width_mm' => 'integer',
            'attempts' => 'integer',
            'last_attempt_at' => 'datetime',
            'printed_at' => 'datetime',
        ];
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }
}
