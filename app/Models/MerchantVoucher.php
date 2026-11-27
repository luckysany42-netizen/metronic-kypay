<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MerchantVoucher extends Model
{
    protected $fillable = [
        'code',
        'title',
        'description',
        'discount_type',
        'discount_amount',
        'min_transaction',
        'max_discount',
        'merchant_id',
        'merchant_category_id',
        'start_date',
        'end_date',
        'quota',
        'is_active',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
        'min_transaction' => 'decimal:2',
        'max_discount'    => 'decimal:2',
        'quota'           => 'integer',
        'is_active'       => 'boolean',
        'start_date'      => 'datetime',
        'end_date'        => 'datetime',
    ];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MerchantCategory::class, 'merchant_category_id');
    }

    public function userVouchers(): HasMany
    {
        return $this->hasMany(UserVoucher::class, 'voucher_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now());
            });
    }

    /**
     * Hitung nilai diskon berdasarkan nominal transaksi
     */
    public function calculateDiscount(float $amount): float
    {
        if ($amount < (float) $this->min_transaction) {
            return 0;
        }

        if ($this->discount_type === 'percentage') {
            $discount = $amount * ((float) $this->discount_amount / 100);
            if ($this->max_discount && $discount > (float) $this->max_discount) {
                $discount = (float) $this->max_discount;
            }
            return $discount;
        }

        return min((float) $this->discount_amount, $amount);
    }
}
