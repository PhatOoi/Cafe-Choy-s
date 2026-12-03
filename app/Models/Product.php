<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    // Tên bảng sản phẩm trong database.
    protected $table = 'products';

    // Bảng này không dùng created_at/updated_at tự động.
    public $timestamps = false;

    // Các cột cho phép mass assignment khi admin tạo/sửa sản phẩm.
    protected $fillable = [
        'category_id', 'name', 'description', 'price', 'stock', 'image_url', 'status'
    ];

    public function scopeWithoutSmoothies(Builder $query): Builder
    {
        return $query->where('products.name', 'not like', '%sinh tố%')
            ->where('products.name', 'not like', '%sinh to%')
            ->where('products.name', 'not like', '%smoothie%');
    }

    // Danh mục mà sản phẩm thuộc về.
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Các extra có thể áp dụng cho sản phẩm nếu hệ thống dùng bảng pivot product_extras.
    public function extras()
    {
        return $this->belongsToMany(
            Extra::class,
            'product_extras',
            'product_id',
            'extra_id'
        );
    }
}
