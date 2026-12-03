<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuIngredientSeeder extends Seeder
{
    public function run(): void
    {
        // Mã, nguyên liệu, đơn vị, số ngày minh họa và nhóm món dự kiến sử dụng.
        $items = [
            ['CA-PHE', 'Hạt cà phê rang', 'kg', 90, 'Cà phê đen, cà phê sữa, cà phê muối, bạc xỉu, cappuccino, latte, Frappuccino caramel và thạch cà phê'],
            ['SUA-TUOI', 'Sữa tươi không đường', 'lít', 7, 'Bạc xỉu, cappuccino, latte, trà sữa và đá xay'],
            ['SUA-DAC', 'Sữa đặc', 'hộp', 90, 'Cà phê sữa, bạc xỉu và đá xay'],
            ['KEM-SUA', 'Kem sữa', 'hộp', 7, 'Cà phê muối, kem trứng và kem macchiato'],
            ['MUOI', 'Muối', 'kg', 180, 'Cà phê muối'],
            ['DUONG', 'Đường cát', 'kg', 180, 'Cà phê, trà, trà sữa, đá xay và nước ép'],
            ['TRA-DEN', 'Trà đen', 'kg', 120, 'Trà sữa trân châu'],
            ['TRA-THAI-XANH', 'Trà Thái xanh', 'gói', 120, 'Trà sữa Thái xanh'],
            ['TRA-THAI-DO', 'Trà Thái đỏ', 'gói', 120, 'Trà sữa Thái đỏ'],
            ['KEM-BEO', 'Bột kem béo', 'gói', 90, 'Trà sữa trân châu, trà sữa Thái xanh và trà sữa Thái đỏ'],
            ['TRA-LAI', 'Trà lài', 'kg', 120, 'Trà lài và nền trà trái cây'],
            ['TRA-OLONG', 'Trà ô long Thiết Quan Âm', 'kg', 120, 'Trà ô long Thiết Quan Âm'],
            ['DAO', 'Đào ngâm', 'hộp', 90, 'Peach Tea'],
            ['SIRO-DAU', 'Siro dâu', 'chai', 90, 'Trà dâu'],
            ['DUONG-NHAN', 'Nguyên liệu trà dưỡng nhan', 'gói', 90, 'Trà dưỡng nhan'],
            ['TRAI-CAY', 'Trái cây nhiệt đới pha trà', 'kg', 3, 'Trà trái cây nhiệt đới'],
            ['MATCHA', 'Bột matcha', 'gói', 90, 'Đá xay matcha'],
            ['OREO', 'Bánh quy Oreo', 'gói', 90, 'Đá xay Oreo'],
            ['CARAMEL', 'Sốt caramel', 'chai', 90, 'Frappuccino caramel'],
            ['CAM', 'Cam tươi', 'kg', 5, 'Nước ép cam'],
            ['TAO', 'Táo tươi', 'kg', 7, 'Nước ép táo'],
            ['DUA-HAU', 'Dưa hấu', 'kg', 4, 'Nước ép dưa hấu'],
            ['TC-DEN', 'Trân châu đen', 'gói', 90, 'Topping cho trà sữa và các món có tùy chọn'],
            ['TC-VANG', 'Trân châu hoàng kim', 'gói', 90, 'Topping cho trà sữa và các món có tùy chọn'],
            ['THACH-CF', 'Thạch cà phê', 'hộp', 5, 'Topping thạch cà phê'],
            ['KEM-TRUNG', 'Kem trứng', 'hộp', 2, 'Topping kem trứng'],
            ['PHO-MAI', 'Phô mai tươi', 'hộp', 5, 'Topping phô mai tươi'],
            ['MACCHIATO', 'Kem macchiato', 'hộp', 2, 'Topping kem macchiato'],
            ['BANH-MI', 'Bánh mì bơ tỏi', 'cái', 2, 'Bánh mì bơ tỏi và combo bữa sáng'],
            ['CROISSANT', 'Bánh sừng bò', 'cái', 2, 'Bánh sừng bò và combo bữa sáng'],
            ['CHEESECAKE', 'Cheesecake', 'phần', 3, 'Cheesecake'],
            ['COOKIE', 'Cookie chocolate', 'cái', 7, 'Cookie chocolate'],
            ['DONUT', 'Donut', 'cái', 2, 'Donut'],
            ['TIRAMISU', 'Tiramisu', 'phần', 3, 'Tiramisu'],
        ];
        $sampleDate = now('Asia/Ho_Chi_Minh')->startOfDay();

        DB::transaction(function () use ($items, $sampleDate) {
            foreach ($items as [$code, $name, $unit, $days, $menuItems]) {
                Ingredient::firstOrCreate(['lot_number' => 'MAU-MENU-' . $code], [
                    'name' => $name,
                    'unit' => $unit,
                    'stock_quantity' => 0,
                    'minimum_quantity' => 0,
                    'unit_price' => 0,
                    'total_amount' => 0,
                    'purchase_amount' => 0,
                    'received_date' => $sampleDate->toDateString(),
                    'expiry_date' => $sampleDate->copy()->addDays($days)->toDateString(),
                    'is_active' => false,
                    'note' => 'Lô mẫu, HSD minh họa. Thay theo nhãn lô thực tế. Dùng cho: ' . $menuItems,
                ]);
            }
        });
    }
}
