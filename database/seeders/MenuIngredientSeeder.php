<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuIngredientSeeder extends Seeder
{
    public function run(): void
    {
        // Mã cũ, số lô, tên, thương hiệu, đơn vị, số ngày, tồn mẫu, giá mẫu và món sử dụng.
        $items = [
            ['CA-PHE', 'C003', 'Hạt cà phê rang', 'Mộc Hạt', 'kg', 90, 12, 165000, 'Cà phê đen, cà phê sữa, cà phê muối, bạc xỉu, cappuccino, latte, Frappuccino caramel và thạch cà phê'],
            ['SUA-TUOI', 'ST001', 'Sữa tươi không đường', 'Sữa Đồng Cỏ', 'lít', 7, 18, 32000, 'Bạc xỉu, cappuccino, latte, trà sữa và đá xay'],
            ['SUA-DAC', 'SĐ002', 'Sữa đặc', 'Sữa Đồng Cỏ', 'hộp', 90, 14, 49000, 'Cà phê sữa, bạc xỉu và đá xay'],
            ['KEM-SUA', 'KS001', 'Kem sữa', 'Sữa Đồng Cỏ', 'hộp', 7, 8, 115000, 'Cà phê muối, kem trứng và kem macchiato'],
            ['MUOI', 'MU001', 'Muối', 'Muối Biển Xanh', 'kg', 180, 2, 18000, 'Cà phê muối'],
            ['DUONG', 'Đ002', 'Đường cát', 'Mía Vàng', 'kg', 180, 10, 27000, 'Cà phê, trà, trà sữa, đá xay và nước ép'],
            ['TRA-DEN', 'TD002', 'Trà đen', 'Vườn Trà', 'kg', 120, 6, 195000, 'Trà sữa trân châu'],
            ['TRA-THAI-XANH', 'TTX001', 'Trà Thái xanh', 'Lá Trà Thái', 'gói', 120, 8, 72000, 'Trà sữa Thái xanh'],
            ['TRA-THAI-DO', 'TTĐ001', 'Trà Thái đỏ', 'Lá Trà Thái', 'gói', 120, 8, 75000, 'Trà sữa Thái đỏ'],
            ['KEM-BEO', 'KB002', 'Bột kem béo', 'Bếp Pha Chế', 'gói', 90, 10, 89000, 'Trà sữa trân châu, trà sữa Thái xanh và trà sữa Thái đỏ'],
            ['TRA-LAI', 'TL002', 'Trà lài', 'Vườn Trà', 'kg', 120, 4, 145000, 'Trà lài và nền trà trái cây'],
            ['TRA-OLONG', 'TO001', 'Trà ô long Thiết Quan Âm', 'Vườn Trà', 'kg', 120, 4, 320000, 'Trà ô long Thiết Quan Âm'],
            ['DAO', 'DN001', 'Đào ngâm', 'Vườn Mứt', 'hộp', 90, 12, 56000, 'Peach Tea'],
            ['SIRO-DAU', 'SRD002', 'Siro dâu', 'Vườn Mứt', 'chai', 90, 8, 98000, 'Trà dâu'],
            ['DUONG-NHAN', 'TDN001', 'Nguyên liệu trà dưỡng nhan', 'Vườn Trà', 'gói', 90, 10, 44000, 'Trà dưỡng nhan'],
            ['TRAI-CAY', 'TC001', 'Trái cây nhiệt đới pha trà', 'Vườn Trái Cây', 'kg', 3, 6, 62000, 'Trà trái cây nhiệt đới'],
            ['MATCHA', 'M002', 'Bột matcha', 'Vườn Trà', 'gói', 90, 5, 120000, 'Đá xay matcha'],
            ['OREO', 'OR001', 'Cookie Chocolate', 'Oreo', 'gói', 90, 16, 16000, 'Cookie Chocolate'],
            ['CARAMEL', 'CR001', 'Sốt caramel', 'Bếp Pha Chế', 'chai', 90, 7, 95000, 'Frappuccino caramel'],
            ['CAM', 'CAM001', 'Cam tươi', 'Vườn Trái Cây', 'kg', 5, 15, 35000, 'Nước ép cam'],
            ['TAO', 'TAO001', 'Táo tươi', 'Vườn Trái Cây', 'kg', 7, 12, 49000, 'Nước ép táo'],
            ['DUA-HAU', 'DH001', 'Dưa hấu', 'Vườn Trái Cây', 'kg', 4, 9, 24000, 'Nước ép dưa hấu'],
            ['TC-DEN', 'TCD001', 'Trân châu đen', 'Bếp Topping', 'gói', 90, 14, 55000, 'Topping cho trà sữa và các món có tùy chọn'],
            ['TC-VANG', 'TCV001', 'Trân châu hoàng kim', 'Bếp Topping', 'gói', 90, 12, 68000, 'Topping cho trà sữa và các món có tùy chọn'],
            ['THACH-CF', 'TCF001', 'Thạch cà phê', 'Bếp Topping', 'hộp', 5, 8, 42000, 'Topping thạch cà phê'],
            ['KEM-TRUNG', 'KT001', 'Kem trứng', 'Bếp Topping', 'hộp', 2, 6, 76000, 'Topping kem trứng'],
            ['PHO-MAI', 'PM001', 'Phô mai tươi', 'Bếp Topping', 'hộp', 5, 6, 89000, 'Topping phô mai tươi'],
            ['MACCHIATO', 'MC001', 'Kem macchiato', 'Bếp Topping', 'hộp', 2, 6, 72000, 'Topping kem macchiato'],
            ['BANH-MI', 'BM001', 'Bánh mì bơ tỏi', 'Bếp Bánh Mộc', 'cái', 2, 24, 9000, 'Bánh mì bơ tỏi và combo bữa sáng'],
            ['CROISSANT', 'BSB001', 'Bánh sừng bò', 'Bếp Bánh Mộc', 'cái', 2, 20, 14500, 'Bánh sừng bò và combo bữa sáng'],
            ['CHEESECAKE', 'CC001', 'Cheesecake', 'Bếp Bánh Mộc', 'phần', 3, 12, 24000, 'Cheesecake'],
            ['COOKIE', 'CK001', 'Cookie chocolate', 'Bếp Bánh Mộc', 'cái', 7, 30, 6000, 'Cookie chocolate'],
            ['DONUT', 'DT001', 'Donut', 'Bếp Bánh Mộc', 'cái', 2, 18, 8500, 'Donut'],
            ['TIRAMISU', 'TM001', 'Tiramisu', 'Bếp Bánh Mộc', 'phần', 3, 10, 25500, 'Tiramisu'],
        ];
        $sampleDate = now('Asia/Ho_Chi_Minh')->startOfDay();

        DB::transaction(function () use ($items, $sampleDate) {
            foreach ($items as [$legacyCode, $lotNumber, $name, $brand, $unit, $days, $quantity, $unitPrice, $menuItems]) {
                $productionLeadDays = $days <= 7 ? 0 : 14;
                $sampleStock = [
                    'stock_quantity' => $quantity,
                    'minimum_quantity' => max(1, intdiv($quantity, 4)),
                ];
                $existing = Ingredient::where('lot_number', 'MAU-MENU-' . $legacyCode)->first();
                $note = 'Dùng cho: ' . $menuItems;
                $oldNote = 'Lô mẫu, HSD minh họa. Thay theo nhãn lô thực tế. ' . $note;
                if (!$existing) {
                    $previous = Ingredient::where('name', $name)->whereIn('note', [$note, $oldNote])
                        ->when(in_array($legacyCode, ['OREO', 'COOKIE'], true), fn ($query) => $query->where('unit', $unit))
                        ->first();
                    if ($previous) {
                        $previous->update([
                            'note' => $note,
                            'brand' => $this->brandWithoutSampleLabel($previous, $brand),
                        ] + ($this->needsSampleStock($previous) ? $sampleStock : [])
                          + $this->missingSamplePurchaseData($previous, $quantity, $unitPrice, $productionLeadDays));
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
                        'brand' => $this->brandWithoutSampleLabel($existing, $brand),
                        'note' => $existing->note === $oldNote ? $note : $existing->note,
                    ] + ($this->needsSampleStock($existing) ? $sampleStock : [])
                      + $this->missingSamplePurchaseData($existing, $quantity, $unitPrice, $productionLeadDays));
                    continue;
                }

                Ingredient::create([
                    'lot_number' => $lotNumber,
                    'name' => $name,
                    'brand' => $brand,
                    'unit' => $unit,
                    'unit_price' => $unitPrice,
                    'total_amount' => $quantity * $unitPrice,
                    'purchase_amount' => $quantity * $unitPrice,
                    'received_date' => $sampleDate->toDateString(),
                    'manufacture_date' => $sampleDate->copy()->subDays($productionLeadDays)->toDateString(),
                    'expiry_date' => $sampleDate->copy()->addDays($days)->toDateString(),
                    'is_active' => false,
                    'note' => $note,
                ] + $sampleStock);
            }
        });
    }

    private function brandWithoutSampleLabel(Ingredient $lot, string $brand): string
    {
        return blank($lot->brand) || $lot->brand === $brand . ' (mẫu)' ? $brand : $lot->brand;
    }

    private function missingSamplePurchaseData(Ingredient $lot, int $quantity, int $unitPrice, int $productionLeadDays): array
    {
        $data = [];

        if (!$lot->manufacture_date && $lot->received_date) {
            $data['manufacture_date'] = $lot->received_date->copy()->subDays($productionLeadDays)->toDateString();
        }

        if ((float) $lot->unit_price === 0.0 && (float) $lot->purchase_amount === 0.0 && (float) $lot->total_amount === 0.0) {
            $data['unit_price'] = $unitPrice;
            $data['purchase_amount'] = $quantity * $unitPrice;
            $data['total_amount'] = ($this->needsSampleStock($lot) ? $quantity : (float) $lot->stock_quantity) * $unitPrice;
        }

        return $data;
    }

    private function needsSampleStock(Ingredient $lot): bool
    {
        return !$lot->is_active && (float) $lot->stock_quantity === 0.0 && (float) $lot->minimum_quantity === 0.0;
    }
}
