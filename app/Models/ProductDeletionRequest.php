<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductDeletionRequest extends Model
{
    protected $fillable = ['product_id', 'requested_by', 'reviewed_by', 'status'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
