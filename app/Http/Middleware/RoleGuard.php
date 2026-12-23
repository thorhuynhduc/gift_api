<?php

namespace App\Http\Middleware;

use App\Services\RolePermissions;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Phân quyền theo vai trò (App\Services\RolePermissions), gắn vào nhóm middleware
 * `api` nên chạy SAU khi đã khớp route và TRƯỚC middleware `auth` của route:
 *
 *  1. Route cần đăng nhập mà vai trò không có quyền → 403 (không vào tới controller).
 *  2. Bỏ / ép field gửi lên theo vai trò (vd biên tập không gửi được giá).
 *  3. Xoá khoá giá khỏi JSON trả về cho vai trò không phải admin.
 *
 * Đọc user bằng auth('api')->user() — Passport tự đọc Bearer token, không cần chờ
 * middleware auth. Token sai/hết hạn → user null → middleware auth của route trả 401.
 */
class RoleGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        if (! $route || ! is_object($route)) {
            return $next($request);
        }

        $user = auth('api')->user();
        $role = $user?->role;
        $key = RolePermissions::key($request->method(), $route->uri());

        if ($user && ! RolePermissions::isAdmin($role)) {
            $canDangNhap = collect($route->gatherMiddleware())
                ->contains(fn ($m) => is_string($m) && ($m === 'auth' || str_starts_with($m, 'auth:')));
            if ($canDangNhap && ! RolePermissions::allows($role, $key)) {
                return new JsonResponse(['errors' => [[
                    'code' => Response::HTTP_FORBIDDEN,
                    'message' => 'Tài khoản của bạn không có quyền thực hiện thao tác này.',
                ]]], Response::HTTP_FORBIDDEN);
            }

            if ($bo = RolePermissions::dropInput($role, $key)) {
                $this->boInput($request, $bo);
            }
            if ($ep = RolePermissions::forceInput($role, $key)) {
                $request->merge($ep);
            }
        }

        $response = $next($request);

        $an = RolePermissions::hideFields($user ? (string) $role : null, $key);
        if (($an['keys'] || $an['pattern']) && $response instanceof JsonResponse) {
            $response->setData($this->xoaKhoa($response->getData(true), $an['keys'], $an['pattern']));
        }

        return $response;
    }

    /** Xoá field khỏi cả body JSON lẫn form-data / query. */
    private function boInput(Request $request, array $keys): void
    {
        foreach ($keys as $k) {
            $request->request->remove($k);
            $request->query->remove($k);
        }
        if ($request->isJson()) {
            $request->json()->replace(collect($request->json()->all())->except($keys)->all());
        }
    }

    private function xoaKhoa(mixed $data, array $keys, ?string $pattern): mixed
    {
        if (! is_array($data)) {
            return $data;
        }
        $out = [];
        foreach ($data as $k => $v) {
            if (is_string($k) && (in_array($k, $keys, true) || ($pattern && preg_match($pattern, $k)))) {
                continue;
            }
            $out[$k] = $this->xoaKhoa($v, $keys, $pattern);
        }

        return $out;
    }
}
