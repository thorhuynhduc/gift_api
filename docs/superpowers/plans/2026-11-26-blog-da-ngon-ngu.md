# Blog đa ngôn ngữ — Implementation Plan (Bước 1: khung)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Blog có bản dịch en/ko/zh/ru/ja/es với slug, meta, từ khoá, FAQ riêng; website phục vụ `/<mã>/blogs/<slug>`; admin sửa được; lệnh nạp nội dung JSON có kiểm tra.

**Architecture:** Bảng `blog_translations` (1 dòng = 1 bài × 1 ngôn ngữ) + trường SEO trên `blogs`. `App\Services\BlogLocalizer` ghép bản dịch theo locale request (`SetApiLocale` có sẵn) cho `GET /blogs` và `GET /blogs/{slug}`. Nuxt bỏ `defineI18nRoute(false)` ở blog, lọc hreflang theo `alternates`. Nội dung nạp bằng `blogs:import`, kiểm tra bằng `App\Services\BlogContentValidator`.

**Tech Stack:** Laravel 11 / PHP 8.2 / MySQL 8 (api), Nuxt 3 + @nuxtjs/i18n (fe), Vue 3 + Vite (admin).

**Spec:** `api/docs/superpowers/specs/2026-11-26-blog-da-ngon-ngu-design.md`

## Global Constraints

- Mã ngôn ngữ dịch: chỉ lấy từ `Core\Enums\Language::codes()` = `en, ko, zh, ru, ja, es`; tiếng Việt là bản gốc trên `blogs`, không có dòng `vi` trong `blog_translations`.
- URL bài tiếng Việt cũ (`/blogs/<slug>`) KHÔNG đổi; response tiếng Việt của `GET /blogs` giữ mọi key hiện có.
- Slug mọi ngôn ngữ là ASCII `^[a-z0-9]+(-[a-z0-9]+)*$` (ru/ja/zh/ko dùng phiên âm Latin).
- Meta: lưu tối đa 70/170 ký tự (validate API); khuyến nghị ≤60/155 (admin cảnh báo, validator nội dung báo lỗi).
- `translations` trong response chỉ trả cho vai trò admin (`RolePermissions::isAdmin`), không cho khách.
- Comment tiếng Việt có dấu; commit tiếng Việt không dấu, kết thúc bằng:
  `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>` và `Claude-Session: https://claude.ai/code/session_01GzQufSJa4kxDUgK6cHz3gR`.
- Sửa API → cập nhật `docs/API.md` (+ `docs/DATABASE.md` cho bảng mới) trong cùng task.
- Commit local từng task; **push (= deploy production) chỉ khi chủ shop đồng ý**, thứ tự api → fe → admin.
- Test PHP chạy trong container: `cd api/docker && docker compose up -d && docker compose exec -T app bash -c "cd /var/www/html/api && php vendor/bin/phpunit <path>"` (máy local không có host `mysql`).

## Review Focus

1. Khách vào `/en/blogs/<slug-tiếng-Việt>` của bài đã có bản en → phải 301 sang slug en, không 404, không trùng nội dung.
2. Bài chưa có bản ko → `/ko/blogs` không liệt kê, hreflang của bài không có `ko`, nút đổi ngôn ngữ sang ko đưa về `/ko/blogs`.
3. Admin cập nhật bài mà không gửi `translations` → bản dịch cũ giữ nguyên (không bị xoá).
4. Hai ngôn ngữ dùng cùng slug (vd `da-nang-christmas` cho en và es) → hợp lệ vì unique theo `(locale, slug)`; cùng locale trùng → tự thêm hậu tố.
5. Chạy `blogs:import` hai lần cùng thư mục → không tạo bài/bản dịch trùng.

---

### Task 1: Bảng `blog_translations`, trường SEO, model

**Files:**
- Create: `api/database/migrations/2026_11_26_000001_create_blog_translations_table.php`
- Create: `api/core/src/Models/BlogTranslation.php`
- Modify: `api/core/src/Models/Blog.php`
- Modify: `api/docs/DATABASE.md`
- Test: `api/tests/Feature/BlogTranslationTest.php`

**Interfaces:**
- Produces: `blogs.{meta_title string(70) null, meta_description string(170) null, keywords string(500) null, faq json null}`; bảng `blog_translations {id, blog_id FK cascade, locale string(5), title, slug string(255), excerpt text null, content longText null, meta_title, meta_description, keywords, faq json, timestamps}` unique `(blog_id, locale)`, `(locale, slug)`.
- Produces: `Blog::translations(): HasMany`, `BlogTranslation::blog(): BelongsTo`; cast `faq => array` ở cả hai model; `Blog` thêm 4 trường vào `$fillable`.

- [ ] **Step 1: Test** `test_blog_has_translations_and_cascade_delete`: tạo Blog + 2 BlogTranslation (en, ko) có `faq = [['q'=>'Q','a'=>'A']]` → `$blog->translations()->count() === 2`, `faq[0]['q'] === 'Q'`; `$blog->forceDelete()` → bảng dịch còn 0 dòng của blog đó. `test_translation_slug_unique_per_locale`: cùng slug khác locale lưu được; cùng locale cùng slug → `QueryException`.
- [ ] **Step 2: Chạy test** → FAIL (bảng không tồn tại).
- [ ] **Step 3: Migration + model** (down xoá bảng và 4 cột).
- [ ] **Step 4: Chạy** `php artisan migrate` trong container rồi test → PASS.
- [ ] **Step 5: Ghi `docs/DATABASE.md`, commit** `feat: bang blog_translations va truong SEO cho blog`.

### Task 2: Đọc theo ngôn ngữ — `GET /blogs`, `GET /blogs/{slug}`

**Files:**
- Create: `api/app/Services/BlogLocalizer.php`
- Modify: `api/app/Modules/Blog/Get/GetFeature.php`, `api/app/Modules/Blog/Detail/DetailFeature.php`, `.../Get/GetController.php`, `.../Detail/DetailController.php` (nếu cần đổi kiểu trả về)
- Modify: `api/docs/API.md`
- Test: `api/tests/Feature/BlogLocaleTest.php`

**Interfaces:**
- Consumes: Task 1.
- Produces: `BlogLocalizer::localize(Blog $blog, ?Language $lang, bool $withContent = true): array` — mảng của `$blog->toArray()` với `title, slug, excerpt, content, meta_title, meta_description, keywords, faq` thay bằng bản dịch khi `$lang` có bản, thêm `locale` (`'vi'|mã`), `alternates` (`array<string,string>` mã → slug, luôn có `vi`, chỉ ngôn ngữ có bản dịch; với `Blog` đã `with('translations')`), và `keywords` trả dạng **list<string>** (tách dấu phẩy, bỏ rỗng). Không lộ key `translations`.
- Produces: Detail ngôn ngữ ≠ vi tra `blog_translations.slug` theo locale trước; không thấy thì tra `blogs.slug`/slug locale khác của cùng bài → nếu bài có bản locale này: trả bản đó + `redirect_slug` (slug đúng); nếu không có → 404. Detail tiếng Việt giữ hành vi cũ (slug hoặc id) + `alternates`.
- Produces: List ngôn ngữ ≠ vi: `whereHas('translations', locale)`; filter `search` tìm trong `title` của bản dịch. Paginator giữ `meta` (map qua `through()`).

- [ ] **Step 1: Tests**
  - `test_vietnamese_list_unchanged_plus_alternates`: không header → bài có `slug` tiếng Việt, `alternates.vi` = slug, `alternates.en` có khi có bản en.
  - `test_english_list_only_translated`: 2 bài, 1 bài có bản en; header `Accept-Language: en` → `meta.total === 1`, `data.0.slug === 'christmas-in-da-nang'`, `data.0.title` = tiêu đề en, `data.0.locale === 'en'`.
  - `test_english_detail_by_english_slug`: trả `content`, `faq.0.q` của bản en, `keywords` là mảng.
  - `test_english_detail_by_vietnamese_slug_gives_redirect`: GET `/blogs/<slug-vi>` header en → 200, `redirect_slug === 'christmas-in-da-nang'`.
  - `test_korean_detail_without_translation_404`.
  - `test_public_response_has_no_translations_key`.
- [ ] **Step 2: Chạy** → FAIL.
- [ ] **Step 3: Viết `BlogLocalizer`, nối vào hai Feature** (eager load `images`, `translations`).
- [ ] **Step 4: Chạy** `tests/Feature/BlogLocaleTest.php tests/Feature/BlogTest.php` → PASS (BlogTest cũ không vỡ).
- [ ] **Step 5: `docs/API.md` mục Blog** (header ngôn ngữ, `alternates`, `redirect_slug`, `faq`, `keywords`). Commit `feat: blog tra theo ngon ngu, alternates va redirect_slug`.

### Task 3: Ghi — SEO tiếng Việt + `translations` ở Store/Update, admin đọc được

**Files:**
- Create: `api/app/Services/BlogTranslationWriter.php`
- Modify: `api/app/Modules/Blog/{Store,Update}/{StoreRequest,StoreFeature,UpdateRequest,UpdateFeature}.php`, `api/app/Modules/Blog/Detail/DetailFeature.php`
- Modify: `api/docs/API.md`
- Test: `api/tests/Feature/BlogTranslationWriteTest.php`

**Interfaces:**
- Consumes: Task 1, `BlogLocalizer` (Task 2).
- Produces payload (Store & Update): `meta_title` max:70, `meta_description` max:170, `keywords` string max:500, `faq` array max:10 (`faq.*.q` required string max:300, `faq.*.a` required string max:3000), `translations` array chỉ nhận khoá trong `Language::codes()`; mỗi `translations.<mã>` là `null` (xoá) hoặc object `{title required, slug nullable, excerpt, content, meta_title, meta_description, keywords, faq}` cùng giới hạn.
- Produces: `BlogTranslationWriter::sync(Blog $blog, array $translations): void` — upsert theo `(blog_id, locale)`, `null` → xoá dòng, mã không có trong mảng → không đụng. Slug: `Str::slug(slug ?: title)`, rỗng → `'post'`, trùng trong cùng locale (trừ chính nó) → `-2`, `-3`…
- Produces: Detail (`GET /blogs/{id|slug}`) với user admin (`RolePermissions::isAdmin(auth('api')->user()?->role)`) thêm `translations: {<mã>: {title, slug, excerpt, content, meta_title, meta_description, keywords(string), faq}}`. Update/Store trả cùng dạng đó.
- Gom `uniqueSlug`/`syncImages` trùng lặp giữa Store và Update vào chung một chỗ khi đụng tới (giữ hành vi).

- [ ] **Step 1: Tests**
  - `test_store_with_seo_and_translations`: POST có `meta_title`, `faq`, `translations.en` → DB có 1 dòng en, response `data.translations.en.slug`.
  - `test_update_without_translations_keeps_them` (Review Focus 3).
  - `test_update_translation_null_deletes_it`.
  - `test_duplicate_slug_same_locale_gets_suffix` / `test_same_slug_different_locale_allowed` (Review Focus 4).
  - `test_unknown_locale_rejected` → 422 cho `translations.fr`.
  - `test_non_admin_detail_has_no_translations`: `actingAsEditor()` GET detail → không có key `translations`.
- [ ] **Step 2: Chạy** → FAIL.
- [ ] **Step 3: Request rules, Writer, nối vào Feature.**
- [ ] **Step 4: Chạy cả thư mục Blog tests** → PASS.
- [ ] **Step 5: `docs/API.md`, commit** `feat: luu SEO va ban dich blog tu admin`.

### Task 4: Lệnh `blogs:import` + kiểm tra nội dung

**Files:**
- Create: `api/app/Services/BlogContentValidator.php`
- Create: `api/app/Console/Commands/ImportBlogs.php`
- Create: `api/database/data/blogs/README.md` (định dạng file)
- Modify: `api/CLAUDE.md` (dòng lệnh tự viết + gotcha blog đa ngôn ngữ), `api/docs/API.md` không cần.
- Test: `api/tests/Unit/BlogContentValidatorTest.php`, `api/tests/Feature/ImportBlogsTest.php`

**Interfaces:**
- Consumes: `BlogTranslationWriter::sync` (Task 3).
- File: `<dir>/<vi_slug>/<mã>.json` (mã gồm cả `vi` cho bài mới): `{vi_slug, locale, title, slug, excerpt, content, meta_title, meta_description, keywords: string[], faq: [{q,a}], category?, kind: "new"|"translation"}`.
- Produces: `BlogContentValidator::check(array $item, array $knownSlugs): array{errors: list<string>, warnings: list<string>}`, `$knownSlugs` = `array<locale, list<slug>>`.
  - errors: thiếu `title/slug/content/meta_title/meta_description/keywords`; slug sai regex; `mb_strlen(meta_title) > 60`; `mb_strlen(meta_description) > 155`; locale ≠ vi mà còn chữ đặc trưng tiếng Việt (`/[ăâđêôơưĂÂĐÊÔƠƯạ-ỹẠ-Ỹ]/u` sau khi bỏ hằng `ALLOWED_NAMES` = Đà Nẵng, Hội An, Tết, Phở, Bà Nà, Sơn Trà, Ngũ Hành Sơn, Mỹ Khê, Hùng Vương, Thanh Khê, Linh Ứng, Bánh chưng, Bánh tét, Áo dài, Hoa Đà Nẵng, Nguyên Đán, Cầu Rồng, Sông Hàn, Lì xì, Mứt, Chả giò, Bánh mì, Cao lầu, Mì Quảng); `kind=new` mà thiếu FAQ 3–5 câu, thiếu `<h2>`, hoặc thiếu cả `<table>` lẫn `<ul>/<ol>`.
  - warnings: độ dài `kind=new` ngoài khoảng (vi/en/es/ru: 900–1300 từ; ko: 650–1100 cụm cách nhau dấu cách; zh/ja: 1500–2600 ký tự CJK); link `href` dạng `/blogs/<s>` hoặc `/<mã>/blogs/<s>` mà `<s>` không có trong `$knownSlugs[mã]`.
- Produces: `php artisan blogs:import {dir} {--dry-run}` — đọc mọi file, chạy validator (knownSlugs = DB + các file trong lô), in bảng lỗi/cảnh báo; có lỗi → không ghi gì, exit 1. Ghi: `kind=new` + `vi` → tạo/cập nhật `blogs` theo slug (status `draft` khi tạo mới); bản dịch → tìm blog theo `vi_slug`, không thấy → lỗi; ghi qua `BlogTranslationWriter`. Toàn bộ trong 1 transaction. Chạy lại không trùng (Review Focus 5).

- [ ] **Step 1: Unit tests validator**: meta 61 ký tự → error; `"Giáng sinh"` trong bài en → error, `"Đà Nẵng"` → không; slug `"giáng-sinh"` → error; bài new 500 từ → warning; link `/en/blogs/khong-co` → warning.
- [ ] **Step 2: Feature test** `test_import_twice_is_idempotent`: thư mục tạm có `noel-da-nang/vi.json` + `noel-da-nang/en.json` → chạy 2 lần → 1 blog `draft`, 1 bản en. `test_import_with_error_writes_nothing`.
- [ ] **Step 3: Chạy** → FAIL. **Step 4: Viết.** **Step 5: Chạy** → PASS.
- [ ] **Step 6: Commit** `feat: lenh blogs:import kiem tra va nap noi dung blog da ngon ngu`.

### Task 5: Website — trang blog đa ngôn ngữ

**Files:**
- Modify: `fe/pages/blogs/index.vue`, `fe/pages/blogs/[slug].vue`, `fe/app.vue`, `fe/components/AppNav.vue` (nút đổi ngôn ngữ), `fe/components/AppFooter.vue`, `fe/nuxt.config.ts` (`RULES_NGON_NGU` thêm `/${l}/blogs` swr 1800, `/${l}/blogs/**` swr 3600; xoá câu "Blog chưa có bản dịch…"), `fe/i18n/locales/{vi,en,ko,zh,ru,ja,es}.json`
- Create: `fe/composables/useBlogAlternates.js`

**Interfaces:**
- Consumes: response Task 2 (`locale`, `alternates`, `redirect_slug`, `faq`, `keywords`, `meta_title`, `meta_description`). `fe/services/http.js` đã gửi `Accept-Language` theo locale — kiểm tra lại có chạy ở SSR không.
- Produces: `useBlogAlternates()` → `useState<Record<string,string>|null>('blog-alternates')`; trang bài đặt giá trị, trang khác đặt `null` (reset ở `onBeforeUnmount` hoặc theo route).
- `app.vue`: khi state ≠ null, chỉ giữ link `alternate` có `hreflang` thuộc mã trong state (so theo phần trước `-`) và `x-default` khi có `vi`.
- AppNav: khi state ≠ null và mã đích không có trong state → link tới `localePath('/blogs', mã)`.
- Trang bài: `redirect_slug` → `navigateTo(localePath('/blogs/'+redirect_slug), { redirectCode: 301 })`; `setI18nParams` từ `alternates`; `useSeo` title = `meta_title || title`, description = `meta_description || excerpt`, `path` theo locale; JSON-LD thêm `inLanguage` và `FAQPage` khi có `faq`; khối FAQ (`<h2>` + `<details>`) dưới nội dung; chữ giao diện (`← Tất cả bài viết`, breadcrumb, ngày theo `Intl` locale) qua i18n key `blog.*`.
- Trang danh sách: mọi chữ giao diện qua `blog.*`; tên danh mục qua `blog.cats.<khoá>` với bảng tra 8 tên tiếng Việt hiện có → khoá (`y-nghia-hoa`, `dip-le`, `chuc-mung-qua-tang`, `hoa-cuoi`, `cham-soc-bao-quan`, `review-xu-huong`, `da-nang`, `cau-chuyen-cam-hung`), không khớp → hiện nguyên văn; link bài dùng `localePath`.

- [ ] **Step 1: Seed dữ liệu thử ở API local** (1 bài có bản en, 1 bài chỉ vi) bằng `blogs:import` với thư mục tạm, chạy API docker local, FE `NUXT_PUBLIC_API_BASE=http://localhost:<APP_PORT>/api/v1 npm run dev`.
- [ ] **Step 2: Sửa code** theo Interfaces.
- [ ] **Step 3: Kiểm tra bằng curl** (SSR HTML):
  - `/en/blogs` chỉ có bài có bản en; `/blogs` như cũ (đủ bài).
  - `/en/blogs/<slug-en>`: có `<html lang="en"`, `hreflang="vi"` + `hreflang="en"`, KHÔNG có `hreflang="ko"`, có `"@type":"FAQPage"`, title = meta_title.
  - `/en/blogs/<slug-vi>` → `301` `Location: /en/blogs/<slug-en>`.
  - `/ko/blogs/<slug-en>` → 404.
  - `/blogs/<slug-vi>` giống trước khi sửa (so `<title>` và canonical).
- [ ] **Step 4: `npm run build`** → exit 0.
- [ ] **Step 5: Commit** (repo fe) `Blog da ngon ngu: /<ma>/blogs, hreflang theo ban dich, FAQ`.

### Task 6: Sitemap website

**Files:**
- Modify: `fe/server/routes/sitemap.xml.ts`

**Interfaces:**
- Consumes: `alternates` trong `GET /blogs` (Task 2), hàm `urlTag` có sẵn (đã hỗ trợ `xhtml:link`).
- Mỗi bài: 1 `<url>` cho mỗi ngôn ngữ trong `alternates` (vi → `/blogs/<s>`, mã → `/<mã>/blogs/<s>`), mỗi url kèm `xhtml:link` cho đúng các ngôn ngữ đó + `x-default` = bản vi. Thêm `/<mã>/blogs` cho mọi mã có ít nhất 1 bài.

- [ ] **Step 1: Sửa.** **Step 2:** curl `/sitemap.xml` ở dev: bài chỉ vi → 1 url không có `xhtml:link` của ngôn ngữ khác; bài có en → 2 url, mỗi url 3 link (vi, en, x-default). **Step 3: Commit** `Sitemap: blog theo ban dich`.

### Task 7: Admin — SEO, FAQ, tab ngôn ngữ

**Files:**
- Modify: `admin/src/views/blogs/BlogForm.vue`, `admin/src/views/blogs/BlogsView.vue`
- Create: `admin/src/views/blogs/BlogSeoFields.vue` (meta title/description có đếm ký tự, từ khoá, FAQ thêm/xoá dòng — dùng cho cả bản vi và từng tab dịch)

**Interfaces:**
- Consumes: payload/response Task 3; `LANGS` ở `admin/src/config/langs.js`.
- BlogForm: tab "Tiếng Việt" + 6 tab `LANGS`; tab dịch gồm tiêu đề, slug, mô tả ngắn, `UiEditor` nội dung, `BlogSeoFields`; tab có chấm báo khi đã có bản; nút "Xoá bản dịch" → gửi `translations.<mã> = null`. Lúc sửa, form gọi `blogService.detail(id)` để lấy `translations` (danh sách không có). Chỉ gửi `translations` cho tab đã chạm vào.
- Đếm ký tự: >60 (title) / >155 (description) → chữ màu cảnh báo, không chặn lưu; >70/>170 chặn (khớp API).
- BlogsView: cột "Ngôn ngữ" hiện các mã có trong `alternates` (trừ vi).

- [ ] **Step 1: Sửa.** **Step 2: `npm run build`** → exit 0. **Step 3:** chạy `npm run dev` với API local: tạo bài có FAQ + bản en, sửa lại không đụng tab en → bản en còn; xoá bản en → mất. **Step 4: Commit** `Blog: o SEO, FAQ va tab ban dich`.

### Task 8: Phát hành

- [ ] **Step 1:** Báo chủ shop kết quả các task, xin phép push.
- [ ] **Step 2:** Push `api` → chờ Actions xong → kiểm tra `ssh server` `php artisan migrate:status | grep blog_translations` = Ran; `curl -H 'Accept-Language: en' https://api.shophoadanang.com/api/v1/blogs` → `meta.total = 0`, không lỗi; bản vi không đổi.
- [ ] **Step 3:** Push `fe`, `admin`; kiểm tra `/blogs`, một bài cũ, `/en/blogs` (rỗng nhưng 200), sitemap còn đủ 100 bài vi.
