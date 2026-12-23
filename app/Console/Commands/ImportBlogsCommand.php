<?php

namespace App\Console\Commands;

use App\Services\BlogContentValidator;
use App\Services\BlogTranslationWriter;
use Core\Enums\Language;
use Core\Models\Blog;
use Core\Models\BlogTranslation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Ramsey\Uuid\Uuid;

/**
 * Nạp bài blog đa ngôn ngữ từ file JSON: `<dir>/<slug-tiếng-Việt>/<mã>.json`
 * (định dạng: database/data/blogs/README.md).
 *
 *   php artisan blogs:import database/data/blogs/2026-12-noel-tet --dry-run
 *
 * Kiểm tra TOÀN BỘ lô trước (BlogContentValidator) — một file lỗi là không ghi gì.
 * Chạy lại được: bài khớp theo slug tiếng Việt, bản dịch theo (bài, ngôn ngữ).
 * Bài tiếng Việt MỚI tạo ở trạng thái nháp; bài đã có giữ nguyên trạng thái —
 * admin bật xuất bản sau khi đọc lại.
 */
class ImportBlogsCommand extends Command
{
    protected $signature = 'blogs:import
                            {dir : Thư mục chứa <slug-vi>/<mã>.json}
                            {--dry-run : Chỉ kiểm tra, không ghi DB}';

    protected $description = 'Kiểm tra và nạp bài blog đa ngôn ngữ từ file JSON';

    public function handle(BlogContentValidator $validator, BlogTranslationWriter $writer): int
    {
        $dir = rtrim((string) $this->argument('dir'), '/');
        if (! File::isDirectory($dir)) {
            $this->error("Không thấy thư mục $dir");

            return self::FAILURE;
        }

        [$items, $errors] = $this->load($dir);
        $known = $this->knownSlugs($items);
        $viInBatch = collect($items)->where('locale', 'vi')->pluck('vi_slug')->all();
        $viInDb = Blog::whereIn('slug', collect($items)->pluck('vi_slug')->unique())->pluck('slug')->all();

        $warnings = [];
        foreach ($items as $file => $item) {
            $res = $validator->check($item, $known);
            foreach ($res['errors'] as $e) {
                $errors[] = [$file, $e];
            }
            foreach ($res['warnings'] as $w) {
                $warnings[] = [$file, $w];
            }
            if ($item['locale'] === 'vi' && ($item['slug'] ?? null) !== $item['vi_slug']) {
                $errors[] = [$file, 'bản tiếng Việt phải có slug = vi_slug (tên thư mục)'];
            }
            if ($item['locale'] !== 'vi' && ! in_array($item['vi_slug'], [...$viInBatch, ...$viInDb], true)) {
                $errors[] = [$file, "chưa có bài tiếng Việt \"{$item['vi_slug']}\" (trong DB hoặc trong lô)"];
            }
        }
        [$conflictErrors, $conflictWarnings, $skipVi] = $this->conflicts($items);
        array_push($errors, ...$conflictErrors);
        array_push($warnings, ...$conflictWarnings);

        if ($warnings) {
            $this->warn('Cảnh báo ('.count($warnings).'):');
            $this->table(['File', 'Cảnh báo'], $warnings);
        }
        if ($errors) {
            $this->error('Lỗi ('.count($errors).') — không ghi gì:');
            $this->table(['File', 'Lỗi'], $errors);

            return self::FAILURE;
        }

        $this->info(count($items).' file hợp lệ.');
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        [$created, $updated, $translated] = DB::transaction(fn () => $this->write($items, $writer, $skipVi));
        $this->info("Đã nạp: $created bài mới (nháp), $updated bài cập nhật, $translated bản dịch.");

        return self::SUCCESS;
    }

    /** @return array{0: array<string, array>, 1: list<array{0: string, 1: string}>} */
    private function load(string $dir): array
    {
        $items = [];
        $errors = [];
        $codes = ['vi', ...Language::codes()];

        foreach (File::glob("$dir/*/*.json") as $path) {
            $file = basename(dirname($path)).'/'.basename($path);
            $data = json_decode((string) File::get($path), true);
            if (! is_array($data)) {
                $errors[] = [$file, 'JSON không đọc được: '.json_last_error_msg()];

                continue;
            }
            // Thư mục + tên file là nguồn sự thật cho vi_slug / locale
            $data['vi_slug'] = basename(dirname($path));
            $data['locale'] = basename($path, '.json');
            if (! in_array($data['locale'], $codes, true)) {
                $errors[] = [$file, "mã ngôn ngữ \"{$data['locale']}\" không hợp lệ"];

                continue;
            }
            $data['keywords'] = array_values((array) ($data['keywords'] ?? []));
            $items[$file] = $data;
        }

        if (! $items && ! $errors) {
            $errors[] = [$dir, 'không có file <slug>/<mã>.json nào'];
        }

        return [$items, $errors];
    }

    /**
     * Xung đột mà nạp vào sẽ làm hỏng dữ liệu âm thầm:
     *  - vi.json trùng slug một bài ĐÃ XUẤT BẢN → bỏ qua file đó (cảnh báo), không ghi đè bài
     *    đang chạy; chạy lại cả lô để thêm bản dịch vẫn được
     *  - vi.json trùng slug một bài đã xoá mềm → DB từ chối (slug unique tính cả dòng đã xoá)
     *  - slug bản dịch đã thuộc bài KHÁC cùng ngôn ngữ, hoặc trùng nhau trong lô → writer sẽ
     *    tự đổi thành `-2` và link nội bộ viết theo bảng slug trỏ nhầm bài
     *
     * @return array{0: list<array{0: string, 1: string}>, 1: list<array{0: string, 1: string}>, 2: list<string>}
     *                                                                                                            [lỗi, cảnh báo, vi_slug bỏ qua vi.json]
     */
    private function conflicts(array $items): array
    {
        $errors = [];
        $warnings = [];
        $skipVi = [];
        $existing = Blog::withTrashed()->whereIn('slug', collect($items)->pluck('vi_slug')->unique())->get()->keyBy('slug');

        $seen = [];
        foreach ($items as $file => $item) {
            $blog = $existing[$item['vi_slug']] ?? null;

            if ($item['locale'] === 'vi' && $blog) {
                if ($blog->trashed()) {
                    $errors[] = [$file, "slug \"{$item['vi_slug']}\" thuộc một bài đã xoá — đổi tên thư mục hoặc xoá hẳn bài cũ"];
                } elseif ($blog->status !== 'draft') {
                    $warnings[] = [$file, "bài \"{$item['vi_slug']}\" đang xuất bản — bỏ qua vi.json (chỉ cập nhật bài nháp; sửa bài đang chạy ở admin)"];
                    $skipVi[] = $item['vi_slug'];
                }
            }

            if ($item['locale'] === 'vi' || empty($item['slug'])) {
                continue;
            }
            $k = $item['locale'].'|'.$item['slug'];
            if (isset($seen[$k]) && $seen[$k] !== $item['vi_slug']) {
                $errors[] = [$file, "slug \"{$item['slug']}\" ({$item['locale']}) trùng với bài \"{$seen[$k]}\" trong cùng lô"];
            }
            $seen[$k] = $item['vi_slug'];

            $owner = BlogTranslation::where('locale', $item['locale'])->where('slug', $item['slug'])->value('blog_id');
            if ($owner && $owner !== $blog?->id) {
                $errors[] = [$file, "slug \"{$item['slug']}\" ({$item['locale']}) đã thuộc bài khác — chọn slug khác"];
            }
        }

        return [$errors, $warnings, $skipVi];
    }

    /** @return array<string, list<string>> slug bài đã xuất bản + trong lô, theo ngôn ngữ */
    private function knownSlugs(array $items): array
    {
        // Chỉ bài ĐÃ XUẤT BẢN (bài nháp khách không mở được) + bài trong lô (sẽ bật cùng lúc)
        $known = ['vi' => Blog::where('status', 'published')->pluck('slug')->all()];
        $translations = BlogTranslation::whereHas('blog', fn ($q) => $q->where('status', 'published'))->get(['locale', 'slug']);
        foreach ($translations as $t) {
            $known[$t->locale][] = $t->slug;
        }
        foreach ($items as $item) {
            $known[$item['locale']][] = $item['slug'] ?? '';
        }

        return $known;
    }

    /** @return array{0: int, 1: int, 2: int} */
    private function write(array $items, BlogTranslationWriter $writer, array $skipVi = []): array
    {
        $created = $updated = $translated = 0;
        $fields = fn (array $i) => [
            'title' => $i['title'],
            'excerpt' => $i['excerpt'] ?? null,
            'content' => $i['content'],
            'meta_title' => $i['meta_title'],
            'meta_description' => $i['meta_description'],
            'keywords' => implode(', ', $i['keywords']),
            'faq' => ($i['faq'] ?? null) ?: null,
        ];

        // Bản tiếng Việt trước, để bản dịch cùng lô tìm thấy bài gốc
        foreach (collect($items)->where('locale', 'vi')->whereNotIn('vi_slug', $skipVi) as $item) {
            $blog = Blog::where('slug', $item['vi_slug'])->first();
            if ($blog) {
                $blog->fill($fields($item) + array_filter(['category' => $item['category'] ?? null]))->save();
                $updated++;
            } else {
                Blog::create($fields($item) + [
                    'uuid' => (string) Uuid::uuid4(),
                    'slug' => $item['vi_slug'],
                    'category' => $item['category'] ?? null,
                    'status' => 'draft',
                    'published_at' => null,
                ]);
                $created++;
            }
        }

        foreach (collect($items)->where('locale', '!=', 'vi') as $item) {
            $blog = Blog::where('slug', $item['vi_slug'])->firstOrFail();
            $writer->sync($blog, [$item['locale'] => ['slug' => $item['slug']] + $fields($item)]);
            $translated++;
        }

        return [$created, $updated, $translated];
    }
}
