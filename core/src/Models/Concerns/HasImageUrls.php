<?php

namespace Core\Models\Concerns;

use Illuminate\Support\Str;

trait HasImageUrls
{
    public function getUrlAttribute(): string
    {
        return $this->resolveImageUrl($this->path);
    }

    public function getUrlThumbnailAttribute(): string
    {
        return $this->resolveImageUrl($this->path_thumbnail);
    }

    public function getUrlMediumAttribute(): string
    {
        return $this->resolveImageUrl($this->path_medium);
    }

    protected function resolveImageUrl(?string $path): string
    {
        if (empty($path)) {
            return '';
        }

        // URL cố định (không signed/hết hạn) — og:image & JSON-LD bị crawler cache lâu dài
        $url = Str::startsWith(strtolower($path), ['http', 'https'])
            ? $path
            : url('api/v1/media/'.$path);

        return app()->isProduction() ? str_replace('http://', 'https://', $url) : $url;
    }
}
