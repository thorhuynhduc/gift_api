<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Ngôn ngữ thông báo lỗi: website /en gửi Accept-Language: en
        $middleware->append(\App\Http\Middleware\SetApiLocale::class);
        // Phân quyền theo vai trò (App\Services\RolePermissions) — nhóm 'api' để biết route đã khớp
        $middleware->appendToGroup('api', \App\Http\Middleware\RoleGuard::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
