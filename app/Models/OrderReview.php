<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class OrderReview extends Model
{
    protected $fillable = ['rating', 'feedback', 'share_feedback', 'share_name'];

    protected $casts = ['share_feedback' => 'boolean', 'share_name' => 'boolean'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function getPaidAtAttribute(): ?Carbon
    {
        $paidAt = $this->order?->payment?->paid_at;

        return $paidAt ? Carbon::parse($paidAt)->setTimezone('Asia/Ho_Chi_Minh') : null;
    }
}
