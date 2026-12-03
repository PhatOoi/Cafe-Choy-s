<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->replacePhoto('donut-glazed.jpg', 'donut.jpg');
    }

    public function down(): void
    {
        $this->replacePhoto('donut.jpg', 'donut-glazed.jpg');
    }

    private function replacePhoto(string $from, string $to): void
    {
        DB::table('products')->where('name', 'Donut')
            ->whereIn('category_id', DB::table('categories')->where('slug', 'banh-snack')->select('id'))
            ->where('image_url', $from)
            ->update(['image_url' => $to]);
    }
};
