<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyCheckin extends Model
{
    protected $fillable = [
        'user_id',
        'checkin_date',
        'streak_day',
        'reward_type',
        'reward_amount',
        'voucher_id',
    ];

    protected $casts = [
        'checkin_date'  => 'date',
        'streak_day'    => 'integer',
        'reward_amount' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(MerchantVoucher::class, 'voucher_id');
    }
}
