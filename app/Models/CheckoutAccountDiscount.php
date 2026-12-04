<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckoutAccountDiscount extends Model
{
    protected $fillable = ['checkout_account_id', 'discount_id', 'user_id', 'name', 'type', 'value', 'eligible_base', 'amount'];

    protected $casts = ['value' => 'decimal:2', 'eligible_base' => 'decimal:2', 'amount' => 'decimal:2'];

    public function items()
    {
        return $this->hasMany(CheckoutAccountDiscountItem::class);
    }
}
