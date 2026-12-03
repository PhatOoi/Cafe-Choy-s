<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('ingredients')->where('name', 'Bánh quy Oreo')
            ->where('lot_number', 'OR001')->where('note', 'Dùng cho: Đá xay Oreo')
            ->update(['name' => 'Cookie Chocolate', 'note' => 'Dùng cho: Cookie Chocolate']);
    }

    public function down(): void
    {
        DB::table('ingredients')->where('name', 'Cookie Chocolate')
            ->where('lot_number', 'OR001')->where('note', 'Dùng cho: Cookie Chocolate')
            ->update(['name' => 'Bánh quy Oreo', 'note' => 'Dùng cho: Đá xay Oreo']);
    }
};
