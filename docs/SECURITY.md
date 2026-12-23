# Bảo mật — vấn đề đang tồn tại & hướng xử lý

Tài liệu này ghi lại các vấn đề bảo mật **phát hiện được khi rà soát mã nguồn ngày 2026-07-27**.
Mức độ theo tác động thực tế lên hệ thống production `shophoadanang.com`.

> Đây là kết quả đọc mã nguồn tĩnh, **không phải** kết quả pentest. Không có nghĩa là danh sách đã đầy đủ.

---

## 🔴 Nghiêm trọng — cần xử lý ngay

### 1. RCE không cần xác thực qua `POST /api/artisan`

**Vị trí**: [`routes/api.php`](../routes/api.php)

```php
Route::post('artisan', function () {
    return shell_exec('php ../artisan ' . request()->input('command'));
});
```

Endpoint này **public, không auth, không rate-limit theo hành vi**. Nội dung `command` do người gọi
truyền vào được nối thẳng vào chuỗi shell.

**Tác động**: bất kỳ ai trên Internet cũng có thể:
- chạy lệnh hệ điều hành tuỳ ý trong container (`; cat /var/www/html/api/.env`, `; curl ... | sh`),
- đọc `.env` → lấy `DB_PASSWORD`, khoá Passport, khoá AWS, khoá PayOS,
- xoá sạch database (`db:wipe`), tạo tài khoản admin, đọc/sửa mọi đơn hàng.

Đây là toàn quyền kiểm soát hệ thống chỉ bằng một lệnh `curl`.

**Xử lý**: **xoá hẳn route này.** Nếu thật sự cần chạy artisan từ xa thì dùng SSH — đây là việc của
người vận hành, không phải của HTTP endpoint. Nếu buộc phải giữ, tối thiểu phải: yêu cầu auth admin,
whitelist cứng danh sách lệnh cho phép, và dùng `Artisan::call()` thay vì `shell_exec`.

Sau khi xoá, **phải coi như toàn bộ secret đã lộ** và xoay vòng (rotate) tất cả: mật khẩu DB, khoá
Passport, khoá AWS, khoá PayOS, `APP_KEY`.

---

### 2. Secret thật bị commit vào `.env.example`

**Vị trí**: [`.env.example`](../.env.example) — có trong Git từ commit đầu tiên (`b0720dc init`)

File này đang chứa giá trị thật, không phải placeholder:

| Biến                            | Nội dung bị lộ                                            |
|---------------------------------|-----------------------------------------------------------|
| `PASSPORT_PRIVATE_KEY`          | Khoá riêng RSA 4096-bit **đầy đủ** — ký toàn bộ token API |
| `PASSPORT_PUBLIC_KEY`           | Khoá công khai tương ứng                                  |
| `PASSPORT_PERSONAL_ACCESS_CLIENT_SECRET` | Client secret của Passport                        |
| `MAIL_PASSWORD`                 | App password Gmail của `thorhuynhduc@gmail.com`           |
| `APP_KEY`                       | Khoá mã hoá Laravel                                       |
| `AWS_ACCESS_KEY_ID` / `SECRET`  | Khoá AWS thật (đang bị comment nhưng vẫn nằm trong lịch sử Git) |

**Tác động**: có `PASSPORT_PRIVATE_KEY` là **tự ký được access token hợp lệ cho bất kỳ user nào**,
kể cả admin — không cần biết mật khẩu. Có `MAIL_PASSWORD` là gửi mail mạo danh được.

**Xử lý**:
1. Rotate ngay: sinh lại khoá Passport (`php artisan passport:keys --force` rồi phát hành lại client),
   đổi app password Gmail, đổi `APP_KEY`, thu hồi khoá AWS.
2. Thay `.env.example` bằng placeholder thật sự (`PASSPORT_PRIVATE_KEY=`, `MAIL_PASSWORD=your_app_password`).
3. Secret vẫn nằm trong **lịch sử Git** — xoá khỏi lịch sử bằng `git filter-repo`, hoặc chấp nhận
   rằng lịch sử đã lộ và coi việc rotate ở bước 1 là biện pháp chính.

---

### 3. GitHub Personal Access Token nằm trong URL remote của cả 3 repo

**Vị trí**: `.git/config` của `api/`, `fe/`, `admin/`

```
origin  https://ghp_xxxxxxxxxxxxxxxxxxxx@github.com/thorhuynhduc/shop_hoa_api.git
```

Token **không** bị commit (`.git/config` không được version-control), nhưng nó nằm trong plaintext
trên đĩa và lộ ra mỗi khi ai đó chạy `git remote -v`, chia sẻ màn hình, hay đóng gói thư mục dự án.

**Tác động**: token `ghp_` thường có scope `repo` → đọc/ghi được toàn bộ private repo của tài khoản.

**Xử lý**:
1. Thu hồi token tại https://github.com/settings/tokens.
2. Chuyển sang SSH remote:
   ```bash
   git remote set-url origin git@github.com:thorhuynhduc/shop_hoa_api.git
   ```
   (làm cho cả 3 repo), hoặc dùng `gh auth login` / credential helper của hệ điều hành.

---

## 🟠 Cao — nên xử lý sớm

### 4. Endpoint upload file không cần xác thực

**Vị trí**: [`app/Modules/File/routes.php`](../app/Modules/File/routes.php)

```php
Route::post('file/generate-presigned-url', GeneratePresignedUrlController::class);
Route::post('file/upload', UploadController::class);
```

Cả hai nằm ngoài nhóm `auth`. Bất kỳ ai cũng upload được file lên storage của shop.

**Tác động**: đầy dung lượng/hoá đơn S3, dùng domain của shop để host nội dung xấu (phishing, malware),
và nếu validate MIME chưa chặt thì có thể là bước đệm để lưu file thực thi.

**Ghi chú**: hai trang public `/hoa` và `/len-don` bên FE **có dùng** upload mà không đăng nhập, nên
không thể chỉ thêm `auth` là xong. Xem mục 5.

**Xử lý gợi ý**: giới hạn kích thước + whitelist MIME theo extension thật (không tin `Content-Type`),
rate-limit theo IP, và gắn upload vào một token dùng-một-lần phát cho phiên `/hoa`, `/len-don`.

---

### 5. Ba endpoint ghi dữ liệu quan trọng đang để public

| Endpoint                  | Ai gọi                          | Rủi ro                                       |
|---------------------------|----------------------------------|-----------------------------------------------|
| `POST /products/public`   | Trang `/hoa` cho thợ tạo sản phẩm | Ai cũng tạo được sản phẩm hiện trên website  |
| `POST /orders/custom`     | Trang `/len-don` cho admin lên đơn | Ai cũng tạo được đơn hàng rác               |
| `POST /tracking/visit`    | FE ghi nhận lượt xem              | Bơm số liệu thống kê sai lệch                |

Đây là đánh đổi có chủ ý (comment trong code ghi rõ "không cần login" cho tiện thợ/admin), nhưng hiện
**không có lớp bảo vệ nào** — không token, không rate-limit riêng, không CAPTCHA.

**Xử lý gợi ý**: đặt trang `/hoa` và `/len-don` sau một mã truy cập đơn giản (shared secret trong
query, đổi định kỳ), hoặc phát token ngắn hạn; thêm `throttle` riêng cho 3 route này.

---

### 6. Rate limit quá lỏng

**Vị trí**: [`app/Providers/RouteServiceProvider.php`](../app/Providers/RouteServiceProvider.php)

```php
RateLimiter::for('api', fn ($request) => Limit::perMinute(1000)->by($request->ip()));
```

1000 request/phút/IP là gần như không giới hạn. Đặc biệt nguy hiểm với `POST /auth/login`
(brute-force mật khẩu) và các endpoint public ở mục 5.

**Xử lý**: giữ 1000/phút cho GET đọc dữ liệu nhưng thêm limiter riêng chặt hơn cho login
(ví dụ 5–10 lần/phút/IP) và cho các route ghi public.

---

### 7. CORS mở cho mọi origin

**Vị trí**: [`config/cors.php`](../config/cors.php) — `'allowed_origins' => ['*']`

`supports_credentials` đang là `false` nên tác động hạn chế (không kèm cookie), nhưng API vẫn cho phép
mọi website gọi thay mặt trình duyệt của khách.

**Xử lý**: liệt kê cụ thể `https://shophoadanang.com`, `https://admin.shophoadanang.com`
(và `http://localhost:3000`, `http://localhost:5174` cho dev).

---

## 🟡 Trung bình — nên cải thiện

### 8. ~~Không có phân quyền theo vai trò (RBAC)~~ — ĐÃ LÀM (15/11/2026)

Đã có `App\Http\Middleware\RoleGuard` + `App\Services\RolePermissions` (xem `api/CLAUDE.md` gotcha 32):
chặn mặc định, chỉ `admin` toàn quyền, `bien_tap` chỉ sản phẩm + loài hoa và không thấy giá. Đồng thời ẩn
giá nhập loài hoa khỏi `GET /ingredients` công khai. Phần dưới là mô tả cũ, giữ để tham khảo.

Bảng `users` có cột `role` với các giá trị `quan_tri_vien`, `quan_ly`, `nhan_vien`, `khach_hang`
(xem `database/seeders/`), nhưng **không có middleware nào kiểm tra role**. Mọi route bảo vệ chỉ dùng
`['auth', 'verified']` — nghĩa là một `nhan_vien` đã đăng nhập có toàn quyền y hệt `quan_tri_vien`:
xoá sản phẩm, sửa cấu hình thanh toán, xoá người dùng khác.

**Xử lý**: thêm middleware `role:` và gắn vào các route nhạy cảm (`/user*`, `/payment-settings`,
`/settings`, các `DELETE`).

### 9. Token lưu trong `localStorage`

Admin lưu access token ở `localStorage` (`hdn_admin_token` — `admin/src/services/http.js`),
FE cũng vậy (`hoadn_token`). Bất kỳ lỗ hổng XSS nào cũng lấy được token.

**Xử lý**: cân nhắc httpOnly cookie + CSRF token. Đây là thay đổi lớn — ưu tiên thấp hơn mục 1–3.

### 10. `APP_DEBUG=true` trong `.env.example`

Nếu vô tình copy sang production, Laravel sẽ hiển thị stack trace kèm giá trị biến môi trường ra
trình duyệt. Đặt `APP_DEBUG=false` làm mặc định trong file mẫu.

### 11. `SitemapController` / `ShiftScheduleController` nằm ngoài kiến trúc module

Hai controller này ở `app/Http/Controllers/` thay vì `app/Modules/`, và `GET /shift-schedule`
(cả `web` lẫn `api`) không có auth. Cần rà xem nó lộ thông tin nhân sự gì.

---

## Thứ tự xử lý đề xuất

1. Xoá route `/api/artisan` → deploy ngay.
2. Rotate toàn bộ secret (Passport, `APP_KEY`, Gmail, AWS, PayOS, DB).
3. Thu hồi GitHub PAT, đổi remote sang SSH.
4. Dọn `.env.example` thành placeholder.
5. Siết rate-limit login + CORS.
6. Bảo vệ nhóm endpoint public (upload, `/products/public`, `/orders/custom`).
7. Thêm RBAC theo `role`.

---

## Checklist khi thêm endpoint mới

- [ ] Route có nằm trong nhóm `['auth', 'verified']` không? Nếu **không**, đã ghi rõ lý do trong comment chưa?
- [ ] Có FormRequest validate đầy đủ mọi input không?
- [ ] Endpoint ghi dữ liệu đã có `throttle` phù hợp chưa?
- [ ] Có trả về field nhạy cảm nào ra response không (password hash, token, email nội bộ)?
- [ ] Nếu nhận file: đã whitelist MIME + giới hạn dung lượng chưa?
- [ ] Có cần kiểm tra `role` không, hay mọi user đăng nhập đều được phép?
