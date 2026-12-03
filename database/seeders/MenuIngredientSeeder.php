<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuIngredientSeeder extends Seeder
{
    public function run(): void
    {
        // Mã cũ, số lô, tên, thương hiệu mẫu, đơn vị, số ngày, tồn mẫu và món sử dụng.
        $items = [
            ['CA-PHE', 'C003', 'Hạt cà phê rang', 'Mộc Hạt (mẫu)', 'kg', 90, 12, 'Cà phê đen, cà phê sữa, cà phê muối, bạc xỉu, cappuccino, latte, Frappuccino caramel và thạch cà phê'],
            ['SUA-TUOI', 'ST001', 'Sữa tươi không đường', 'Sữa Đồng Cỏ (mẫu)', 'lít', 7, 18, 'Bạc xỉu, cappuccino, latte, trà sữa và đá xay'],
            ['SUA-DAC', 'SĐ002', 'Sữa đặc', 'Sữa Đồng Cỏ (mẫu)', 'hộp', 90, 14, 'Cà phê sữa, bạc xỉu và đá xay'],
            ['KEM-SUA', 'KS001', 'Kem sữa', 'Sữa Đồng Cỏ (mẫu)', 'hộp', 7, 8, 'Cà phê muối, kem trứng và kem macchiato'],
            ['MUOI', 'MU001', 'Muối', 'Muối Biển Xanh (mẫu)', 'kg', 180, 2, 'Cà phê muối'],
            ['DUONG', 'Đ002', 'Đường cát', 'Mía Vàng (mẫu)', 'kg', 180, 10, 'Cà phê, trà, trà sữa, đá xay và nước ép'],
            ['TRA-DEN', 'TD002', 'Trà đen', 'Vườn Trà (mẫu)', 'kg', 120, 6, 'Trà sữa trân châu'],
            ['TRA-THAI-XANH', 'TTX001', 'Trà Thái xanh', 'Lá Trà Thái (mẫu)', 'gói', 120, 8, 'Trà sữa Thái xanh'],
            ['TRA-THAI-DO', 'TTĐ001', 'Trà Thái đỏ', 'Lá Trà Thái (mẫu)', 'gói', 120, 8, 'Trà sữa Thái đỏ'],
            ['KEM-BEO', 'KB002', 'Bột kem béo', 'Bếp Pha Chế (mẫu)', 'gói', 90, 10, 'Trà sữa trân châu, trà sữa Thái xanh và trà sữa Thái đỏ'],
            ['TRA-LAI', 'TL002', 'Trà lài', 'Vườn Trà (mẫu)', 'kg', 120, 4, 'Trà lài và nền trà trái cây'],
            ['TRA-OLONG', 'TO001', 'Trà ô long Thiết Quan Âm', 'Vườn Trà (mẫu)', 'kg', 120, 4, 'Trà ô long Thiết Quan Âm'],
            ['DAO', 'DN001', 'Đào ngâm', 'Vườn Mứt (mẫu)', 'hộp', 90, 12, 'Peach Tea'],
            ['SIRO-DAU', 'SRD002', 'Siro dâu', 'Vườn Mứt (mẫu)', 'chai', 90, 8, 'Trà dâu'],
            ['DUONG-NHAN', 'TDN001', 'Nguyên liệu trà dưỡng nhan', 'Vườn Trà (mẫu)', 'gói', 90, 10, 'Trà dưỡng nhan'],
            ['TRAI-CAY', 'TC001', 'Trái cây nhiệt đới pha trà', 'Vườn Trái Cây (mẫu)', 'kg', 3, 6, 'Trà trái cây nhiệt đới'],
            ['MATCHA', 'M002', 'Bột matcha', 'Vườn Trà (mẫu)', 'gói', 90, 5, 'Đá xay matcha'],
            ['OREO', 'OR001', 'Bánh quy Oreo', 'Oreo (mẫu)', 'gói', 90, 16, 'Đá xay Oreo'],
            ['CARAMEL', 'CR001', 'Sốt caramel', 'Bếp Pha Chế (mẫu)', 'chai', 90, 7, 'Frappuccino caramel'],
            ['CAM', 'CAM001', 'Cam tươi', 'Vườn Trái Cây (mẫu)', 'kg', 5, 15, 'Nước ép cam'],
            ['TAO', 'TAO001', 'Táo tươi', 'Vườn Trái Cây (mẫu)', 'kg', 7, 12, 'Nước ép táo'],
            ['DUA-HAU', 'DH001', 'Dưa hấu', 'Vườn Trái Cây (mẫu)', 'kg', 4, 9, 'Nước ép dưa hấu'],
            ['TC-DEN', 'TCD001', 'Trân châu đen', 'Bếp Topping (mẫu)', 'gói', 90, 14, 'Topping cho trà sữa và các món có tùy chọn'],
            ['TC-VANG', 'TCV001', 'Trân châu hoàng kim', 'Bếp Topping (mẫu)', 'gói', 90, 12, 'Topping cho trà sữa và các món có tùy chọn'],
            ['THACH-CF', 'TCF001', 'Thạch cà phê', 'Bếp Topping (mẫu)', 'hộp', 5, 8, 'Topping thạch cà phê'],
            ['KEM-TRUNG', 'KT001', 'Kem trứng', 'Bếp Topping (mẫu)', 'hộp', 2, 6, 'Topping kem trứng'],
            ['PHO-MAI', 'PM001', 'Phô mai tươi', 'Bếp Topping (mẫu)', 'hộp', 5, 6, 'Topping phô mai tươi'],
            ['MACCHIATO', 'MC001', 'Kem macchiato', 'Bếp Topping (mẫu)', 'hộp', 2, 6, 'Topping kem macchiato'],
            ['BANH-MI', 'BM001', 'Bánh mì bơ tỏi', 'Bếp Bánh Mộc (mẫu)', 'cái', 2, 24, 'Bánh mì bơ tỏi và combo bữa sáng'],
            ['CROISSANT', 'BSB001', 'Bánh sừng bò', 'Bếp Bánh Mộc (mẫu)', 'cái', 2, 20, 'Bánh sừng bò và combo bữa sáng'],
            ['CHEESECAKE', 'CC001', 'Cheesecake', 'Bếp Bánh Mộc (mẫu)', 'phần', 3, 12, 'Cheesecake'],
            ['COOKIE', 'CK001', 'Cookie chocolate', 'Bếp Bánh Mộc (mẫu)', 'cái', 7, 30, 'Cookie chocolate'],
            ['DONUT', 'DT001', 'Donut', 'Bếp Bánh Mộc (mẫu)', 'cái', 2, 18, 'Donut'],
            ['TIRAMISU', 'TM001', 'Tiramisu', 'Bếp Bánh Mộc (mẫu)', 'phần', 3, 10, 'Tiramisu'],
        ];
        $sampleDate = now('Asia/Ho_Chi_Minh')->startOfDay();

        DB::transaction(function () use ($items, $sampleDate) {
            foreach ($items as [$legacyCode, $lotNumber, $name, $brand, $unit, $days, $quantity, $menuItems]) {
                $sampleStock = [
                    'stock_quantity' => $quantity,
                    'minimum_quantity' => max(1, intdiv($quantity, 4)),
                ];
                $existing = Ingredient::where('lot_number', 'MAU-MENU-' . $legacyCode)->first();
                $note = 'Dùng cho: ' . $menuItems;
                $oldNote = 'Lô mẫu, HSD minh họa. Thay theo nhãn lô thực tế. ' . $note;
                if (!$existing) {
                    $previous = Ingredient::where('name', $name)->whereIn('note', [$note, $oldNote])->first();
                    if ($previous) {
                        $previous->update([
                            'note' => $note,
                            'brand' => filled($previous->brand) ? $previous->brand : $brand,
                        ] + ($this->needsSampleStock($previous) ? $sampleStock : []));
                        continue;
                    }
                }

                $prefix = substr($lotNumber, 0, -3);
                $number = (int) substr($lotNumber, -3);
                while (Ingredient::where('lot_number', $lotNumber)->exists()) {
                    $lotNumber = $prefix . str_pad((string) ++$number, 3, '0', STR_PAD_LEFT);
                }

                if ($existing) {
                    $existing->update([
                        'lot_number' => $lotNumber,
                        'brand' => filled($existing->brand) ? $existing->brand : $brand,
                        'note' => $existing->note === $oldNote ? $note : $existing->note,
                    ] + ($this->needsSampleStock($existing) ? $sampleStock : []));
                    continue;
                }

                Ingredient::create([
                    'lot_number' => $lotNumber,
                    'name' => $name,
                    'brand' => $brand,
                    'unit' => $unit,
                    'unit_price' => 0,
                    'total_amount' => 0,
                    'purchase_amount' => 0,
                    'received_date' => $sampleDate->toDateString(),
                    'expiry_date' => $sampleDate->copy()->addDays($days)->toDateString(),
                    'is_active' => false,
                    'note' => $note,
                ] + $sampleStock);
            }
        });
    }

    private function needsSampleStock(Ingredient $lot): bool
    {
        return !$lot->is_active && (float) $lot->stock_quantity === 0.0 && (float) $lot->minimum_quantity === 0.0;
    }
}
