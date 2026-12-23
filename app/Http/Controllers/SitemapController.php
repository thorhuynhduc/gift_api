<?php

namespace App\Http\Controllers;

use Core\Models\Blog;
use Core\Models\Product;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $base = rtrim(env('APP_FE_URL', 'http://localhost:3998'), '/');

        $urls = [
            ['loc' => "$base/",                'freq' => 'daily',   'pri' => '1.0'],
            ['loc' => "$base/san-pham",        'freq' => 'daily',   'pri' => '0.9'],
            ['loc' => "$base/cuoi-va-su-kien", 'freq' => 'weekly',  'pri' => '0.8'],
            ['loc' => "$base/blogs",           'freq' => 'weekly',  'pri' => '0.7'],
            ['loc' => "$base/lien-he",         'freq' => 'monthly', 'pri' => '0.6'],
        ];

        foreach (Product::query()->select('id', 'updated_at')->get() as $p) {
            $urls[] = [
                'loc'     => "$base/san-pham/{$p->id}",
                'freq'    => 'weekly',
                'pri'     => '0.7',
                'lastmod' => optional($p->updated_at)->toAtomString(),
            ];
        }

        foreach (Blog::query()->where('status', 'published')->select('slug', 'updated_at')->get() as $b) {
            $urls[] = [
                'loc'     => "$base/blogs/{$b->slug}",
                'freq'    => 'monthly',
                'pri'     => '0.6',
                'lastmod' => optional($b->updated_at)->toAtomString(),
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($u['loc']) . "</loc>\n";
            if (!empty($u['lastmod'])) {
                $xml .= "    <lastmod>{$u['lastmod']}</lastmod>\n";
            }
            $xml .= "    <changefreq>{$u['freq']}</changefreq>\n";
            $xml .= "    <priority>{$u['pri']}</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
