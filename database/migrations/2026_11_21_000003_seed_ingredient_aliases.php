<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nạp tên gọi khác (tiếng Anh / Latin / cách gọi khác) cho các loài hoa đang có, để AI và form
 * sản phẩm nhận ra loài đã có thay vì tạo trùng. Khoá theo TÊN loài; chỉ điền khi `aliases` còn
 * trống nên không ghi đè tên gọi khác chủ shop đã nhập tay. Tên không có trong DB thì bỏ qua.
 */
return new class extends Migration
{
    private const ALIASES = [
        'Hoa Hồng Ecu' => 'Hồng Ecuador, Ecuador Rose',
        'Hoa Hồng Trắng' => 'White Rose',
        'Thuỷ Tiên' => 'Narcissus, Daffodil',
        'Hoa Tulip' => 'Uất Kim Hương',
        'Hoa Baby Trắng' => 'Gypsophila, Baby\'s Breath',
        'Hoa Hướng Dương' => 'Sunflower, Hướng Nhật Quỳ',
        'Hoa Cẩm Chướng' => 'Carnation',
        'Hoa Lan Hồ Điệp' => 'Phalaenopsis, Moth Orchid',
        'Hoa Cát Tường Trắng' => 'Lisianthus Trắng, White Lisianthus, Eustoma Trắng',
        'Hoa Đồng Tiền Nhí' => 'Gerbera Nhí, Mini Gerbera',
        'Hoa Phi Yến Trắng' => 'Delphinium Trắng, Larkspur Trắng',
        'Hoa Sen Hồng' => 'Pink Lotus',
        'Hoa Cẩm Tú Cầu (Lụa)' => 'Hydrangea Lụa, Silk Hydrangea',
        'Hoa Ly Kép Hồng' => 'Lily Kép Hồng, Double Pink Lily',
        'Hoa Mẫu Đơn ( Peony )' => 'Peony, Mẫu Đơn',
        'Hoa Ren Trắng' => 'Ammi, Queen Anne\'s Lace',
        'Hoa Cẩm Tú Cầu Hồng' => 'Hydrangea Hồng, Pink Hydrangea',
        'Hoa Hồng Môn' => 'Anthurium',
        'Hoa Thược Dược' => 'Dahlia',
        'Hoa Mao Lương Cánh Bướm' => 'Ranunculus, Mao Lương',
        'Hoa Lan Vũ Nữ Vàng' => 'Oncidium, Lan Vũ Nữ',
        'Hoa Thiên Điểu' => 'Bird of Paradise, Strelitzia, Chim Thiên Đường',
        'Hoa Diên Vĩ' => 'Iris',
        'Hoa Ly Đơn' => 'Lily Đơn, Single Lily',
        'Hoa Scabiosa' => 'Pincushion Flower',
        'Cẩm Tú Cầu Xanh' => 'Blue Hydrangea, Hydrangea Xanh',
        'Cẩm Tú Cầu Xanh Bơ' => 'Hydrangea Xanh Bơ',
        'Cúc Margaret' => 'Margaret Daisy',
        'Calla Lily' => 'Hoa Rum, Calla',
        'Hoa sen' => 'Lotus, Liên Hoa',
        'Hoa hồng Leo' => 'Climbing Rose',
        'Hoa Lay Ơn Trắng' => 'Gladiolus Trắng, White Gladiolus, Lay-ơn Trắng',
        'Lá Monstera' => 'Monstera, Lá Trầu Bà Lá Xẻ',
        'Lá Bạch Đàn' => 'Eucalyptus',
        'Lá Cau Cảnh' => 'Areca Palm Leaf',
        'Hoa Hồng Cam' => 'Orange Rose',
        'Hoa Hồng Đỏ' => 'Red Rose',
        'Hoa Hồng Vàng' => 'Yellow Rose',
        'Hoa Hồng Phấn' => 'Pastel Pink Rose',
        'Hoa Hồng Xanh Dương' => 'Blue Rose',
        'Hoa Hồng Kem' => 'Cream Rose',
        'Lan Mokara Đỏ' => 'Red Mokara',
        'Hoa Đồng Tiền' => 'Gerbera, Cúc Đồng Tiền',
        'Hoa Mõm Sói' => 'Snapdragon, Hoa Mõm Chó',
        'Mao Lương Hồng' => 'Pink Ranunculus',
        'Đồng Tiền Lớn' => 'Large Gerbera',
        'Đồng Tiền Kép' => 'Double Gerbera',
        'Cẩm Tú Cầu Trắng' => 'White Hydrangea',
        'Lan Mokara Cam' => 'Orange Mokara',
        'Lan Mokara Vàng' => 'Yellow Mokara',
        'Phi yến tím' => 'Purple Delphinium, Larkspur Tím',
        'Cát tường xoăn hồng' => 'Lisianthus Xoăn Hồng, Pink Ruffled Lisianthus',
        'Phi Yến Xanh' => 'Blue Delphinium, Larkspur Xanh',
        'Lan Hồ Điệp Đen (Nhuộm)' => 'Black Phalaenopsis',
        'Hoa Chuông Campanula Trắng' => 'White Campanula, Bellflower',
        'Lan Thái trắng' => 'Dendrobium Trắng',
        'Lá bạc' => 'Dusty Miller',
        'Cỏ đồng tiền' => 'Dichondra, Pennywort',
    ];

    public function up(): void
    {
        foreach (self::ALIASES as $name => $aliases) {
            DB::table('ingredients')->where('name', $name)->where(fn ($q) => $q->whereNull('aliases')->orWhere('aliases', ''))->update(['aliases' => $aliases]);
        }
    }

    public function down(): void
    {
        foreach (self::ALIASES as $name => $aliases) {
            DB::table('ingredients')->where('name', $name)->where('aliases', $aliases)->update(['aliases' => null]);
        }
    }
};
