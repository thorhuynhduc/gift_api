<?php

namespace App\Services;

/**
 * Phân quyền theo `users.role` — áp ở middleware App\Http\Middleware\RoleGuard.
 *
 * Nguyên tắc CHẶN MẶC ĐỊNH: chỉ `admin` có toàn quyền. Mọi vai trò khác chỉ gọi
 * được các route cần đăng nhập có trong ROUTES của vai trò đó; vai trò lạ / rỗng
 * (vd tài khoản tự đăng ký qua /auth/register) không gọi được route nào cần đăng nhập
 * ngoài vài route chung (xem thông tin mình, đổi mật khẩu). Thêm route admin mới thì
 * vai trò khác TỰ ĐỘNG bị chặn, không cần nhớ sửa ở đây.
 *
 * Route công khai (không middleware auth) không bị chặn, nhưng dữ liệu trả về vẫn
 * được lọc (ẩn giá) cho vai trò không phải admin — xem hideFields().
 */
class RolePermissions
{
    public const ADMIN = 'admin';

    /** Biên tập sản phẩm: sửa thông tin/ảnh/công thức mẫu, tạo mẫu, thêm/sửa loài hoa — không thấy giá. */
    public const EDITOR = 'bien_tap';

    public const ROLES = [self::ADMIN, self::EDITOR];

    public const LABELS = [self::ADMIN => 'Quản trị', self::EDITOR => 'Biên tập sản phẩm'];

    /** Route cần đăng nhập mà mọi tài khoản đều gọi được (layout admin + tự đổi mật khẩu). */
    private const COMMON = [
        'GET api/v1/user/info',
        'GET api/v1/my-notifications',
        'POST api/v1/user/change-password',
    ];

    /** "METHOD uri" của route (uri y như khai báo, có {id}). */
    private const ROUTES = [
        self::EDITOR => [
            'POST api/v1/products',
            'PUT api/v1/products/{id}',
            'POST api/v1/products/{id}/ai-recipe',
            'POST api/v1/product-ai-analyses',
            'GET api/v1/product-ai-analyses/{token}',
            'POST api/v1/ingredients',
            'PUT api/v1/ingredients/{id}',
        ],
    ];

    /**
     * Field gửi lên bị BỎ (không lỗi, chỉ lờ đi) theo vai trò + route. Biên tập không
     * đổi được giá, giá tự động, bật/tắt bán, ghim, khuyến mãi; với loài hoa không đổi
     * được giá, hao hụt, dễ dập, vỏ đựng, còn/hết hàng (đều làm đổi giá hoặc tắt bán mẫu).
     */
    private const DROP_INPUT = [
        self::EDITOR => [
            'POST api/v1/products' => ['price', 'price_auto', 'complex_wrap', 'is_sale', 'is_sold', 'is_sellable', 'featured_order', 'status'],
            'PUT api/v1/products/{id}' => ['price', 'price_auto', 'complex_wrap', 'is_sale', 'is_sold', 'is_sellable', 'featured_order', 'status'],
            'POST api/v1/ingredients' => ['price', 'wastage_percent', 'is_fragile', 'is_container', 'in_stock', 'status', 'flower_source_id', 'last_updated_at'],
            'PUT api/v1/ingredients/{id}' => ['price', 'wastage_percent', 'is_fragile', 'is_container', 'in_stock', 'status', 'flower_source_id', 'last_updated_at'],
        ],
    ];

    /** Giá trị ép thêm khi TẠO mới (cột NOT NULL / an toàn mặc định). */
    private const FORCE_INPUT = [
        self::EDITOR => [
            'POST api/v1/products' => ['price' => 0, 'price_auto' => 0, 'is_sellable' => 0],
            'POST api/v1/ingredients' => ['price' => 0],
        ],
    ];

    public static function isAdmin(?string $role): bool
    {
        return $role === self::ADMIN;
    }

    public static function key(string $method, string $uri): string
    {
        return strtoupper($method).' '.ltrim($uri, '/');
    }

    public static function allows(?string $role, string $routeKey): bool
    {
        return self::isAdmin($role)
            || in_array($routeKey, self::COMMON, true)
            || in_array($routeKey, self::ROUTES[$role] ?? [], true);
    }

    public static function dropInput(?string $role, string $routeKey): array
    {
        return self::DROP_INPUT[$role][$routeKey] ?? [];
    }

    public static function forceInput(?string $role, string $routeKey): array
    {
        return self::FORCE_INPUT[$role][$routeKey] ?? [];
    }

    /**
     * Khoá JSON bị xoá khỏi response (mọi cấp) theo vai trò. null role = khách chưa
     * đăng nhập: chỉ ẩn giá nhập ở danh sách loài hoa (website chỉ cần tên).
     *
     * @return array{keys: string[], pattern: ?string}
     */
    public static function hideFields(?string $role, string $routeKey): array
    {
        if (self::isAdmin($role)) {
            return ['keys' => [], 'pattern' => null];
        }
        $loaiHoa = str_starts_with($routeKey, 'GET api/v1/ingredients');
        if ($role === null) {
            return $loaiHoa ? ['keys' => ['price', 'wastage_percent'], 'pattern' => null] : ['keys' => [], 'pattern' => null];
        }

        // Đã đăng nhập nhưng không phải admin: không thấy bất kỳ con số giá / tiền nào
        return ['keys' => ['wastage_percent', 'revenue', 'amount', 'total_amount', 'paid_amount', 'remaining_amount', 'deposit_amount'], 'pattern' => '/price/i'];
    }
}
