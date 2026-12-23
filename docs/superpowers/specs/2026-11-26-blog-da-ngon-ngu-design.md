# Blog đa ngôn ngữ + nội dung Giáng sinh/Tết — thiết kế

Ngày: 26/11/2026 · Trạng thái: chờ chủ shop duyệt

## Mục đích

Khách nước ngoài (en/ko/zh/ru/ja/es) đang vào bản dịch của website nhưng blog chỉ có tiếng Việt
(`defineI18nRoute(false)`, footer ẩn link Blog ở bản dịch). Mục tiêu: đưa 100 bài hiện có + bài
mới lên đủ 7 ngôn ngữ, mỗi bản có slug, meta, từ khoá riêng để lên Google ở từng thị trường,
và kéo khách đọc blog sang trang sản phẩm.

**Không làm:** tự dịch bằng máy lúc chạy; đổi URL bài tiếng Việt cũ; dịch tên danh mục blog trong DB.
**Thất bại dù chạy được:** bài dịch lẫn tiếng Việt; hreflang trỏ tới bản không tồn tại (Google báo lỗi);
URL tiếng Việt cũ đổi hoặc 404; bài mới Noel/Tết tranh từ khoá với `hoa-noel-giang-sinh-da-nang`, `hoa-tet-da-nang`.

## Cách làm đã chọn (Approaches)

1. **Bảng `blog_translations` riêng** ← chủ shop chọn. Slug riêng duy nhất theo ngôn ngữ, chứa được trường SEO,
   biết ngay bài nào có bản nào.
2. Thêm cột `<field>_<mã>` vào `blogs` như sản phẩm — loại: ~50 cột, slug phải dò 7 cột, thêm trường SEO là thêm 7 cột.

Thứ tự làm (chủ shop chốt): (1) khung đa ngôn ngữ → (2) 14 bài Giáng sinh + Tết → (3) dịch 100 bài theo đợt.

## Dữ liệu (api)

- `blogs` thêm: `meta_title` (70), `meta_description` (170), `keywords` (string, cách nhau dấu phẩy, từ khoá chính đứng đầu), `faq` (JSON `[{q,a}]`, nullable). Bài cũ để trống → dùng `title`/`excerpt` như hiện nay.
- Bảng mới `blog_translations`: `id`, `blog_id` (FK, xoá theo), `locale` (`Language::codes()`), `title`, `slug`, `excerpt`, `content` (longText), `meta_title`, `meta_description`, `keywords`, `faq` (JSON), timestamps. Unique `(blog_id, locale)` và `(locale, slug)`.
- Trạng thái nháp/xuất bản, ngày, ảnh, danh mục: dùng của `blogs` (một bài một trạng thái cho mọi ngôn ngữ).

## API

- `GET /blogs`: locale theo `Accept-Language` (middleware `SetApiLocale` có sẵn). Tiếng Việt → như cũ. Ngôn ngữ khác → **chỉ bài có bản dịch locale đó**, `title/slug/excerpt/meta_*` lấy từ bản dịch. Mỗi bài trả thêm `alternates` `{vi: slug, en: slug, …}` (chỉ ngôn ngữ đã có) — sitemap và hreflang dùng.
- `GET /blogs/{slug}`: tra slug theo locale; trả nội dung đã ghép + `alternates`. Gọi bằng slug của ngôn ngữ khác (vd slug tiếng Việt dưới `/en`) mà bài có bản locale đó → trả kèm `redirect_slug` để website chuyển 301; không có bản → 404.
- Admin: `GET /blogs/{id}` có thêm `translations` khi đã đăng nhập vai trò admin; `POST/PUT /blogs` nhận các trường SEO tiếng Việt + `translations: {en: {...}, …}` (gửi `null` cho một mã = xoá bản đó). Slug trùng → tự thêm hậu tố như hiện nay.
- Lệnh `php artisan blogs:import <thư mục>`: nạp file JSON (mục "Nội dung"), khớp bài theo slug tiếng Việt, tạo mới nếu chưa có, chạy lại không sinh trùng, có `--dry-run`.
- Cập nhật `docs/API.md`, `docs/DATABASE.md`.

## Website (fe)

- Bỏ `defineI18nRoute(false)` ở `pages/blogs/*`; thêm `routeRules` swr cho `/<mã>/blogs/**`; footer hiện link Blog ở mọi ngôn ngữ (link "giữ hoa tươi" trỏ slug theo ngôn ngữ, chưa có thì ẩn).
- Trang bài: `setI18nParams` theo `alternates` để nút đổi ngôn ngữ sang đúng slug; ngôn ngữ chưa có bản → nút đưa về `/<mã>/blogs`. hreflang chỉ phát cho ngôn ngữ có trong `alternates` (lọc trong `app.vue` qua một state trang bài đặt). `meta_title`/`meta_description` nếu có. Khối FAQ hiển thị dưới bài + JSON-LD `FAQPage`. Breadcrumb/ngày/chữ giao diện theo i18n.
- Trang danh sách: chữ giao diện vào `i18n/locales/*.json` (7 file); tên 8 danh mục blog dịch bằng bảng tra trong i18n (DB vẫn lưu tiếng Việt).
- Sitemap: mỗi bài một nhóm URL với `xhtml:link` chỉ cho ngôn ngữ có bản dịch, x-default = tiếng Việt.

## Admin

- Form bài: thêm meta title (đếm ký tự, cảnh báo >60), meta description (>155), từ khoá, FAQ (thêm/xoá dòng hỏi-đáp).
- Tab theo ngôn ngữ (`LANGS` có sẵn) cho tiêu đề, slug, mô tả ngắn, nội dung (UiEditor), meta, từ khoá, FAQ.
- Danh sách blog: cột nhỏ hiện các mã ngôn ngữ đã có bản dịch.

## Nội dung

- File JSON, mỗi bài × ngôn ngữ một file `content/blogs/<slug-vi>/<mã>.json` (để ngoài repo web, trong `api/database/data/blogs/`):
  `{vi_slug, locale, title, slug, excerpt, content(HTML h2/h3/ul/table), meta_title, meta_description, keywords[], faq[{q,a}], category}`.
- **Bước 2 — 14 bài mới**: Bài A Giáng sinh ở Đà Nẵng (du lịch, check-in, lễ nhà thờ, cầu Rồng/Bà Nà, quà Noel, thời tiết), Bài B Tết Nguyên Đán ở Việt Nam/Đà Nẵng (phong tục, mâm cỗ, quà Tết, lưu ý du khách). Góc du lịch–văn hoá, khác bài hoa Noel/hoa Tết cũ và link sang chúng. 900–1.300 từ, H2/H3, ≥1 bảng hoặc danh sách tóm tắt, FAQ 3–5 câu, 2–3 link nội bộ tới bài cũ cùng chủ đề (link theo slug cùng ngôn ngữ; bước 3 chưa xong thì trỏ trước tới slug dự kiến trong bảng slug, kiểm tra tự động báo link nào chưa có bài để không bật xuất bản sớm), CTA tới danh mục/sản phẩm thật lấy từ API.
- **Bước 3 — 100 bài × 6 ngôn ngữ**: bản địa hoá, độ dài tương đương bài gốc (~270–820 từ, không độn lên 900), có meta + từ khoá bản địa; FAQ 3 câu. Link nội bộ trong bài gốc đổi sang slug cùng ngôn ngữ (bảng slug lập trước khi viết).
- Kiểm tra tự động trước khi nạp: độ dài meta, slug trùng/không hợp lệ, số từ (đếm theo ký tự với zh/ja), chữ có dấu tiếng Việt trong bài ngoại ngữ (trừ danh sách tên riêng: Đà Nẵng, Tết, Hội An…), link nội bộ trỏ tới slug có thật.
- Shop thật lấy từ code/settings: K325/54/77 Hùng Vương, 06:30–23:00, giao nội thành trong 2 giờ, đặt web trước ≥5 tiếng, phí ship theo km, hotline 0822 802 411. Không bịa khuyến mãi/giá.
- Bản ru/ja/ko/zh nên được người bản xứ đọc lướt trước khi bật xuất bản.

## Phần builder tự quyết

Tên migration/class, giao diện tab ngôn ngữ ở admin, cách chia đợt dịch, bảng tra tên danh mục, xử lý ảnh bìa bài mới
(chưa có ảnh → để trống, admin gắn sau).

## Việc cần chủ shop

- Cho phép chạy nhiều tác tử viết song song (tốn chi phí) — hỏi lại trước bước 2.
- Ảnh bìa cho 2 bài mới.
