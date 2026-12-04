<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckoutAccountDiscountItem extends Model
{
    protected $fillable = ['checkout_account_discount_id', 'order_item_id', 'eligible_base', 'discount_amount', 'tax_reduction'];

    protected $casts = ['eligible_base' => 'decimal:2', 'discount_amount' => 'decimal:2', 'tax_reduction' => 'decimal:2'];

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function application()
    {
        return $this->belongsTo(CheckoutAccountDiscount::class, 'checkout_account_discount_id');
    }
}
