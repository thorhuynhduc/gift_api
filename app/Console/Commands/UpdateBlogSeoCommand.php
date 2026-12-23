<?php

namespace App\Console\Commands;

use App\Services\BlogContentValidator;
use Core\Models\Blog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Bổ sung meta_title, meta_description, faq (và tuỳ chọn content) cho bài tiếng Việt
 * ĐANG CHẠY mà không đụng tiêu đề, slug hay trạng thái bài. `blogs:import` cố ý bỏ qua
 * vi.json của bài đã xuất bản (để không ghi đè cả bài), nên phần này đi đường riêng.
 * Sửa content bài tiếng Việt KHÔNG tự cập nhật các bản dịch.
 *
 *   php artisan blogs:update-seo database/data/blogs/seo-vi/2026-12.json --dry-run
 *
 * File: { "<slug-tiếng-Việt>": { "meta_title": "…", "meta_description": "…",
 *         "faq": [{ "q": "…", "a": "…" }], "content": "<p>…</p>" } } — khoá nào không có
 *         thì giữ nguyên.
 * Kiểm tra cả lô trước, một lỗi là không ghi gì. Chạy lại bao nhiêu lần cũng được.
 */
class UpdateBlogSeoCommand extends Command
{
    protected $signature = 'blogs:update-seo
                            {file : File JSON slug → { meta_title, meta_description, faq }}
                            {--dry-run : Chỉ kiểm tra, không ghi DB}';

    protected $description = 'Bổ sung meta, FAQ, nội dung cho bài blog tiếng Việt đang chạy';

    private const FIELDS = ['meta_title', 'meta_description', 'faq', 'content'];

    public function handle(): int
    {
        $file = (string) $this->argument('file');
        $data = File::exists($file) ? json_decode((string) File::get($file), true) : null;
        if (! is_array($data) || ! $data) {
            $this->error("Không đọc được $file");

            return self::FAILURE;
        }

        $blogs = Blog::whereIn('slug', array_keys($data))->get()->keyBy('slug');
        $errors = [];

        foreach ($data as $slug => $item) {
            if (! $blogs->has($slug)) {
                $errors[] = [$slug, 'không có bài tiếng Việt với slug này'];

                continue;
            }
            foreach ($this->check((array) $item) as $e) {
                $errors[] = [$slug, $e];
            }
        }

        if ($errors) {
            $this->error('Lỗi ('.count($errors).') — không ghi gì:');
            $this->table(['Bài', 'Lỗi'], $errors);

            return self::FAILURE;
        }

        $this->info(count($data).' bài hợp lệ.');
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        DB::transaction(function () use ($data, $blogs) {
            foreach ($data as $slug => $item) {
                $blogs[$slug]->fill(array_intersect_key($item, array_flip(self::FIELDS)))->save();
            }
        });
        $this->info('Đã cập nhật '.count($data).' bài.');

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function check(array $item): array
    {
        $errors = [];
        $len = fn ($s) => mb_strlen(trim((string) $s));

        if (array_key_exists('meta_title', $item)
            && ($len($item['meta_title']) === 0 || $len($item['meta_title']) > BlogContentValidator::META_TITLE_MAX)) {
            $errors[] = 'meta_title phải 1–'.BlogContentValidator::META_TITLE_MAX.' ký tự (đang '.$len($item['meta_title']).')';
        }
        if (array_key_exists('meta_description', $item)
            && ($len($item['meta_description']) === 0 || $len($item['meta_description']) > BlogContentValidator::META_DESCRIPTION_MAX)) {
            $errors[] = 'meta_description phải 1–'.BlogContentValidator::META_DESCRIPTION_MAX.' ký tự (đang '.$len($item['meta_description']).')';
        }
        if (array_key_exists('content', $item)) {
            $html = (string) $item['content'];
            if (trim(strip_tags($html)) === '') {
                $errors[] = 'content rỗng';
            }
            // Tiêu đề bài đã là H1; FAQ do website tự hiển thị từ trường faq
            if (preg_match('/<h1[\s>]/i', $html)) {
                $errors[] = 'content không được chứa <h1>';
            }
        }
        foreach (array_diff(array_keys($item), self::FIELDS) as $k) {
            $errors[] = "khoá \"$k\" không được hỗ trợ (chỉ ".implode(', ', self::FIELDS).')';
        }
        if (array_key_exists('faq', $item)) {
            $faq = $item['faq'];
            if (! is_array($faq) || ! array_is_list($faq) || count($faq) < 2 || count($faq) > 6) {
                $errors[] = 'faq phải là danh sách 2–6 câu';
            } else {
                foreach ($faq as $i => $qa) {
                    if (! is_array($qa) || $len($qa['q'] ?? '') === 0 || $len($qa['a'] ?? '') === 0) {
                        $errors[] = 'faq câu '.($i + 1).' thiếu q hoặc a';
                    }
                }
            }
        }

        return $errors;
    }
}
