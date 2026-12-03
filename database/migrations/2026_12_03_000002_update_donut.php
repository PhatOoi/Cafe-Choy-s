<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $donuts = DB::table('products')->where('name', 'Donut')
            ->whereIn('category_id', DB::table('categories')->where('slug', 'banh-snack')->select('id'));

        (clone $donuts)->where('image_url', '1779522330.jpg')->where('price', 60000000)->delete();

        $donuts->where('image_url', 'donut.jpg')->where('price', 20000)
            ->update(['price' => 22000, 'image_url' => 'donut-glazed.jpg']);
    }

    public function down(): void
    {
        $donuts = DB::table('products')->where('name', 'Donut')
            ->whereIn('category_id', DB::table('categories')->where('slug', 'banh-snack')->select('id'));

        $donuts->where('image_url', 'donut-glazed.jpg')->where('price', 22000)
            ->update(['price' => 20000, 'image_url' => 'donut.jpg']);
    }
};
