<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'buyer_id', 'total_amount', 'admin_fee', 'grand_total',
        'status', 'shipping_name', 'shipping_phone', 'shipping_address',
        'courier', 'tracking_number', 'notes', 'admin_notes', 'verified_by',
        'verified_at', 'escrow_released_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'admin_fee' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'verified_at' => 'datetime',
            'escrow_released_at' => 'datetime',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
