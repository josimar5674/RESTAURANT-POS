<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceRevision extends Model
{
    protected $fillable = [
        'invoice_id',
        'user_id',
        'event_type',
        'reason',
        'previous_payload',
        'new_payload',
        'changes',
        'previous_payments',
    ];

    protected function casts(): array
    {
        return [
            'previous_payload' => 'array',
            'new_payload' => 'array',
            'changes' => 'array',
            'previous_payments' => 'array',
        ];
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
