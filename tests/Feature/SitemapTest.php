<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sitemap_returns_xml(): void
    {
        $res = $this->get('/sitemap.xml');
        $res->assertOk();
        $this->assertStringContainsString('application/xml', $res->headers->get('Content-Type'));
        $res->assertSee('<urlset', false);
        $res->assertSee('/san-pham', false);
    }
}
