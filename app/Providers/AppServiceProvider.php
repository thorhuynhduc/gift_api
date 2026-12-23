<?php

namespace App\Providers;

use App\Services\IndexNow;
use Core\Exceptions\Handler;
use Core\Models\Blog;
use Core\Models\BlogTranslation;
use Core\Models\Product;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind CustomHandler vào ExceptionHandler interface
        $this->app->singleton(ExceptionHandler::class, Handler::class);
        $this->app->singleton(IndexNow::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->baoIndexNow();
    }

    /**
     * Sản phẩm/bài blog đổi → gom URL (đủ 7 ngôn ngữ) báo IndexNow lúc kết thúc
     * request. Trang bị ẩn/xoá cũng báo để Bing thấy 404 và gỡ sớm.
     */
    private function baoIndexNow(): void
    {
        $indexNow = fn (): IndexNow => $this->app->make(IndexNow::class);

        // `saved` chạy cả khi save() không đổi gì → chỉ báo khi thật sự có thay đổi
        $coDoi = fn ($m) => $m->wasRecentlyCreated || $m->wasChanged();

        $sanPham = function (Product $p) use ($indexNow) {
            $indexNow()->addAllLocales('/san-pham/'.$p->id);
        };
        Product::saved(fn (Product $p) => $coDoi($p) && $sanPham($p));
        Product::deleted($sanPham);

        Blog::saved(function (Blog $b) use ($indexNow, $coDoi) {
            if ($coDoi($b) && $b->status === 'published' && $b->slug) {
                $indexNow()->add('/blogs/'.$b->slug);
            }
        });
        BlogTranslation::saved(function (BlogTranslation $t) use ($indexNow, $coDoi) {
            if ($coDoi($t) && $t->slug && $t->locale && $t->blog?->status === 'published') {
                $indexNow()->add('/'.$t->locale.'/blogs/'.$t->slug);
            }
        });

        $this->app->terminating(fn () => $indexNow()->flush());
        // Queue worker chạy mãi không "terminating" → gửi sau mỗi job
        Queue::after(fn () => $indexNow()->flush());
    }
}
