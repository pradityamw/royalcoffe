<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasUuids;

    protected $fillable = [
        'invoice_number',
        'idempotency_key',
        'table_id',
        'order_type',
        'cashier_id',
        'cashier_shift_id',
        'customer_name',
        'subtotal',
        'tax',
        'service',
        'total',
        'payment_method',
        'cash_received',
        'cash_change',
        'payment_status',
        'order_status',
        'is_continued',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'float',
            'tax' => 'float',
            'service' => 'float',
            'total' => 'float',
            'cash_received' => 'float',
            'cash_change' => 'float',
            'is_continued' => 'boolean',
        ];
    }

    public function cashierShift(): BelongsTo
    {
        return $this->belongsTo(CashierShift::class, 'cashier_shift_id');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(CafeTable::class, 'table_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
