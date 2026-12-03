<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')->where('slug', 'nuoc-ep')
            ->where('name', 'Nước Ép & Sinh Tố')->update(['name' => 'Nước Ép']);
    }

    public function down(): void
    {
        DB::table('categories')->where('slug', 'nuoc-ep')
            ->where('name', 'Nước Ép')->update(['name' => 'Nước Ép & Sinh Tố']);
    }
};
