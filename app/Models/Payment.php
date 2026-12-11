<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Payment extends Model
{
    protected $fillable = [
        'uuid',
        'order_id',
        'checkout_account_id',
        'cash_register_session_id',
        'user_id',
        'method',
        'amount',
        'foreign_amount',
        'currency_code',
        'exchange_rate',
        'reference',
        'notes',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'foreign_amount' => 'decimal:4',
        'exchange_rate' => 'decimal:4',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($payment) {
            if (!$payment->uuid) {
                $payment->uuid = (string) Str::uuid();
            }
        });
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function checkoutAccount()
    {
        return $this->belongsTo(CheckoutAccount::class);
    }

    public function cashRegisterSession()
    {
        return $this->belongsTo(CashRegisterSession::class, 'cash_register_session_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
