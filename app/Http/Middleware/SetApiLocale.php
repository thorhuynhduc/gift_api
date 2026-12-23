<?php

namespace App\Http\Middleware;

use Closure;
use Core\Enums\Language;
use Illuminate\Http\Request;

/**
 * Chọn ngôn ngữ cho thông báo lỗi trả về khách.
 *
 * Website bản dịch (/en /ko /zh /ru /ja /es) gửi đúng header
 * `Accept-Language: <mã 2 chữ>` (fe/services/http.js); mọi trường hợp khác —
 * website tiếng Việt, admin, SSR không gửi header — là tiếng Việt. Cố tình so
 * khớp CHÍNH XÁC mã chứ không đọc header trình duyệt kiểu "en-US,en;q=0.9":
 * nhân viên dùng Chrome tiếng Anh vào admin vẫn phải thấy lỗi tiếng Việt.
 *
 * Câu tiếng Việt chính là khoá dịch (`__('Giỏ hàng đang trống')`), bản dịch
 * nằm ở lang/<mã>.json. Locale vi không có file nên __() trả nguyên câu gốc.
 */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): mixed
    {
        $lang = strtolower(trim((string) $request->header('Accept-Language')));
        app()->setLocale(Language::fromLocale($lang)?->value ?? 'vi');

        return $next($request);
    }
}
