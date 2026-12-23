<?php

namespace App\Services;

/**
 * Kiểm tra một bài blog (một ngôn ngữ) trước khi `blogs:import` nạp vào DB.
 *
 *   errors   → chặn nạp cả lô (meta quá dài, slug sai, lẫn tiếng Việt, bài mới thiếu FAQ/H2/danh sách…)
 *   warnings → chỉ báo (độ dài bài mới lệch khoảng, link nội bộ tới bài chưa có)
 *
 * Hàm thuần, không đụng DB — danh sách slug đã có truyền vào qua $knownSlugs.
 */
class BlogContentValidator
{
    public const META_TITLE_MAX = 60;

    public const META_DESCRIPTION_MAX = 155;

    /**
     * Tên riêng giữ nguyên tiếng Việt được phép xuất hiện trong bài ngoại ngữ
     * (thường kèm giải thích). Thêm tên mới vào đây thay vì nới regex.
     */
    public const ALLOWED_NAMES = [
        'Gift Da Nang', 'Đà Nẵng', 'Hội An', 'Tết Nguyên Đán', 'Nguyên Đán', 'Tết', 'Phở', 'Bà Nà', 'Sơn Trà',
        'Ngũ Hành Sơn', 'Mỹ Khê', 'Hùng Vương', 'Thanh Khê', 'Linh Ứng', 'Bánh chưng', 'Bánh tét', 'Áo dài',
        'Cầu Rồng', 'Sông Hàn', 'Lì xì', 'Mứt', 'Chả giò', 'Bánh mì', 'Cao lầu', 'Mì Quảng',
    ];

    /**
     * Chữ chỉ tiếng Việt mới có. Cố ý KHÔNG gồm á é í ó ú ñ ü (tiếng Tây Ban Nha dùng).
     * U+1EA0–U+1EF9 = toàn bộ nguyên âm mang dấu thanh của tiếng Việt.
     */
    private const VIETNAMESE_CHARS = '/[ăâđêôơưĂÂĐÊÔƠƯàèìòùỳãẽĩõũỹÀÈÌÒÙỲÃẼĨÕŨỸ\x{1EA0}-\x{1EF9}]/u';

    /** Ngoài tiếng Tây Ban Nha thì á é í ó ú ý cũng là dấu hiệu lẫn tiếng Việt ("Giáng sinh"). */
    private const VIETNAMESE_CHARS_STRICT = '/[ăâđêôơưĂÂĐÊÔƠƯàèìòùỳãẽĩõũỹÀÈÌÒÙỲÃẼĨÕŨỸáéíóúýÁÉÍÓÚÝ\x{1EA0}-\x{1EF9}]/u';

    /** Độ dài bài MỚI theo ngôn ngữ: [đơn vị đếm, min, max]. */
    private const LENGTH = [
        'words' => [900, 1300],   // vi, en, es, ru
        'ko' => [650, 1100],      // cụm cách nhau dấu cách (eojeol)
        'cjk' => [1500, 2600],    // zh, ja: số ký tự Hán/kana
    ];

    /**
     * @param  array<string, list<string>>  $knownSlugs  locale → slug đã có (DB + lô đang nạp)
     * @return array{errors: list<string>, warnings: list<string>}
     */
    public function check(array $item, array $knownSlugs = []): array
    {
        $errors = [];
        $warnings = [];
        $locale = (string) ($item['locale'] ?? '');
        $isNew = ($item['kind'] ?? 'translation') === 'new';

        foreach (['title', 'slug', 'content', 'meta_title', 'meta_description'] as $f) {
            if (trim((string) ($item[$f] ?? '')) === '') {
                $errors[] = "thiếu $f";
            }
        }
        if (empty(array_filter((array) ($item['keywords'] ?? []), fn ($k) => trim((string) $k) !== ''))) {
            $errors[] = 'thiếu keywords';
        }

        $slug = (string) ($item['slug'] ?? '');
        if ($slug !== '' && ! preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug)) {
            $errors[] = "slug \"$slug\" phải là chữ thường không dấu, số và gạch ngang";
        }
        if (mb_strlen((string) ($item['meta_title'] ?? '')) > self::META_TITLE_MAX) {
            $errors[] = 'meta_title dài '.mb_strlen($item['meta_title']).' ký tự (tối đa '.self::META_TITLE_MAX.')';
        }
        if (mb_strlen((string) ($item['meta_description'] ?? '')) > self::META_DESCRIPTION_MAX) {
            $errors[] = 'meta_description dài '.mb_strlen($item['meta_description']).' ký tự (tối đa '.self::META_DESCRIPTION_MAX.')';
        }

        if ($locale !== 'vi' && ($leak = $this->vietnameseLeak($item))) {
            $errors[] = 'còn chữ tiếng Việt: '.implode(', ', $leak);
        }

        $content = (string) ($item['content'] ?? '');
        if ($isNew) {
            $faq = (array) ($item['faq'] ?? []);
            if (count($faq) < 3 || count($faq) > 5) {
                $errors[] = 'bài mới cần FAQ 3–5 câu (đang có '.count($faq).')';
            }
            if (! preg_match('/<h2[\s>]/i', $content)) {
                $errors[] = 'bài mới thiếu <h2>';
            }
            if (! preg_match('/<(table|ul|ol)[\s>]/i', $content)) {
                $errors[] = 'bài mới thiếu bảng hoặc danh sách tóm tắt';
            }
            if ($w = $this->lengthWarning($locale, $content)) {
                $warnings[] = $w;
            }
        }

        foreach ($this->internalLinks($content) as [$linkLocale, $linkSlug]) {
            if (! in_array($linkSlug, $knownSlugs[$linkLocale] ?? [], true)) {
                $warnings[] = "link nội bộ tới bài chưa có: /$linkLocale/blogs/$linkSlug";
            }
        }

        return ['errors' => $errors, 'warnings' => $warnings];
    }

    /** @return list<string> các từ tiếng Việt tìm thấy (tối đa 5) */
    private function vietnameseLeak(array $item): array
    {
        $faqText = collect((array) ($item['faq'] ?? []))->flatMap(fn ($f) => [$f['q'] ?? '', $f['a'] ?? ''])->implode(' ');
        $text = implode(' ', [
            $item['title'] ?? '', $item['excerpt'] ?? '', strip_tags((string) ($item['content'] ?? '')),
            $item['meta_title'] ?? '', $item['meta_description'] ?? '', implode(' ', (array) ($item['keywords'] ?? [])), $faqText,
        ]);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Bỏ tên riêng được phép (dài trước để "Tết Nguyên Đán" không còn sót "Nguyên Đán")
        $names = self::ALLOWED_NAMES;
        usort($names, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        foreach ($names as $n) {
            $text = preg_replace('/'.preg_quote($n, '/').'/iu', ' ', $text);
        }

        $pattern = ($item['locale'] ?? '') === 'es' ? self::VIETNAMESE_CHARS : self::VIETNAMESE_CHARS_STRICT;
        $found = [];
        foreach (preg_split('/[^\p{L}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if (preg_match($pattern, $word)) {
                $found[$word] = true;
            }
        }

        return array_slice(array_keys($found), 0, 5);
    }

    private function lengthWarning(string $locale, string $html): ?string
    {
        $text = trim(html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if (in_array($locale, ['zh', 'ja'], true)) {
            $n = preg_match_all('/[\p{Han}\p{Hiragana}\p{Katakana}]/u', $text);
            [$min, $max] = self::LENGTH['cjk'];
            $unit = 'ký tự';
        } else {
            $n = count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY));
            [$min, $max] = $locale === 'ko' ? self::LENGTH['ko'] : self::LENGTH['words'];
            $unit = 'từ';
        }

        return $n < $min || $n > $max ? "độ dài {$n} {$unit}, nên trong {$min}–{$max}" : null;
    }

    /** @return list<array{0: string, 1: string}> [locale, slug] của mọi link /blogs/… và /<mã>/blogs/… */
    private function internalLinks(string $html): array
    {
        preg_match_all('#href="(?:https?://(?:www\.)?localhost)?(?:/(en|ko|zh|ru|ja|es))?/blogs/([^"\#?/]+)/?"#i', $html, $m, PREG_SET_ORDER);

        return array_map(fn ($x) => [$x[1] !== '' ? strtolower($x[1]) : 'vi', $x[2]], $m);
    }
}
