# Frontend Nuxt SSR — Hoa Đà Nẵng (`fe/`)

Chi tiết vận hành frontend `shophoadanang.com`: **Nuxt 3 SSR** (`fe/`) chạy bằng Node service, host Nginx reverse proxy vào.

> Vì sao SSR: SPA render phía client → bot Facebook/Zalo/Google không thấy meta/nội dung. Nuxt SSR render HTML + meta + JSON-LD phía server. Đồng thời bật được `sitemap.xml`/`robots.txt` động và cache SWR (xem `fe/README.md`, `fe/PERFORMANCE.md`).

> Phần này nằm trong quy trình tổng ở [`deploy-production.md`](deploy-production.md) (bước 7.1). Doc này đi sâu vào env, systemd, log & xử lý sự cố của riêng FE.

---

## Kiến trúc

```
Internet → Host Nginx :443
   ├─ shophoadanang.com / www   → proxy_pass http://127.0.0.1:3100   (Node SSR — systemd: florist-nuxt)
   ├─ admin.shophoadanang.com   → static /var/www/florist/admin/dist
   └─ api.shophoadanang.com     → proxy_pass http://127.0.0.1:9070    (Docker Laravel)

Node SSR (fe/)
   └─ node .output/server/index.mjs  — bind 127.0.0.1:3100, env NUXT_PUBLIC_*
        gọi API tại NUXT_PUBLIC_API_BASE (https://api.shophoadanang.com/api/v1)
```

## File trong `deploy/` liên quan

```
deploy/
├── systemd/florist-nuxt.service       # unit chạy Node SSR (WorkingDirectory=/var/www/florist/fe)
├── nginx/shophoadanang.com.conf       # nginx reverse proxy → :3100
├── scripts/build-fe-nuxt.sh           # pull + npm ci + build + restart service
└── deploy-nuxt-ssr.md                 # tài liệu này
```

---

## 0. Yêu cầu

- **Node.js ≥ 18** (khuyến nghị 20 LTS) trên host. Kiểm tra: `node -v`.
  Nếu chưa có:
  ```bash
  curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
  apt-get install -y nodejs
  ```
- Code đã có thư mục `fe/` trong repo (`/var/www/florist/fe`).
- DNS + SSL của `shophoadanang.com` đã hoạt động (làm ở `deploy-production.md`). Tái dùng đúng cert đó.

---

## 1. Build lần đầu

```bash
cd /var/www/florist/fe
npm ci
npm run build        # tạo .output/
```

## 2. Cài systemd service

```bash
cp /var/www/florist/api/deploy/systemd/florist-nuxt.service /etc/systemd/system/florist-nuxt.service
systemctl daemon-reload
systemctl enable --now florist-nuxt
systemctl status florist-nuxt --no-pager
```

> Unit dùng `ExecStart=/usr/bin/node ...` (đúng khi cài Node qua NodeSource). Nếu `which node` cho path khác (vd nvm `/root/.nvm/...`), sửa `ExecStart` trong unit cho khớp rồi `systemctl daemon-reload`.

Kiểm tra Node đã chạy:
```bash
curl -I http://127.0.0.1:3100/        # mong đợi: HTTP/1.1 200
```

### Cấu hình biến môi trường

Service nạp biến theo thứ tự: `Environment=` trong unit, rồi `EnvironmentFile=` (`fe/.env.production`) ghi đè. Sửa cấu hình bằng **một trong hai**:

- **Cách A (khuyến nghị)** — sửa `fe/.env.production`:
  ```
  NUXT_PUBLIC_API_BASE=https://api.shophoadanang.com/api/v1
  NUXT_PUBLIC_SITE_URL=https://shophoadanang.com
  NUXT_PUBLIC_GA_ID=G-XXXXXXXXXX     # dán Measurement ID GA4 (trống = tắt)
  ```
- **Cách B** — sửa `Environment=` trong `/etc/systemd/system/florist-nuxt.service`.

Sau khi sửa: `systemctl restart florist-nuxt`.

> `HOST=127.0.0.1`, `PORT=3100` đặt trong unit — không cần đổi. Đổi cổng thì sửa cả unit lẫn `upstream` trong nginx conf.

## 3. Nginx reverse proxy

`deploy/nginx/shophoadanang.com.conf` đã là bản SSR (proxy → :3100), được cài bởi `install-configs.sh` ở `deploy-production.md`. Nếu cần cài/đổi riêng:

```bash
cp /var/www/florist/api/deploy/nginx/shophoadanang.com.conf \
   /etc/nginx/sites-available/shophoadanang.com.conf
ln -sf /etc/nginx/sites-available/shophoadanang.com.conf \
       /etc/nginx/sites-enabled/shophoadanang.com.conf
nginx -t && systemctl reload nginx
```

## 4. Nghiệm thu

```bash
curl -I https://shophoadanang.com/                      # 200
curl -s https://shophoadanang.com/ | grep -o '<title>[^<]*</title>'
curl -I https://shophoadanang.com/sitemap.xml           # 200, application/xml
curl -s https://shophoadanang.com/robots.txt            # có dòng Sitemap:
curl -I https://shophoadanang.com/trang-khong-ton-tai   # 404
```
Thử share 1 link sản phẩm/blog qua [Facebook Debugger](https://developers.facebook.com/tools/debug/) để chắc og:image/title hiện đúng.

---

## Cập nhật định kỳ (sau khi đã cài xong)

```bash
ssh root@shophoadanang.com "/var/www/florist/api/deploy/scripts/build-fe-nuxt.sh"
```
Script: `git pull` → `npm ci` → `npm run build` → `systemctl restart florist-nuxt` → smoke test `:3100`.
Đã được gọi sẵn trong `deploy-all.sh`.

---

## Vận hành & log

```bash
systemctl status florist-nuxt          # trạng thái
journalctl -u florist-nuxt -f          # log realtime
journalctl -u florist-nuxt -n 100      # 100 dòng gần nhất
systemctl restart florist-nuxt         # restart
```

- **TTFB/CWV**: Nuxt cache HTML bằng SWR (`routeRules`) — lần đầu sau deploy có thể chậm, các lần sau nhanh. Trang `/thanh-toan` không cache.
- **Bộ nhớ**: Node SSR ~150–300MB. VPS KVM4 (8GB) thừa sức chạy cùng Docker API.

## Xử lý sự cố

```bash
# Service không lên: xem log lỗi khởi động
journalctl -u florist-nuxt -n 80 --no-pager
# Cổng 3100 bận?
ss -ltnp | grep 3100
# Build hỏng: build lại tay
cd /var/www/florist/fe && npm ci && npm run build && systemctl restart florist-nuxt
```

---

## Lưu ý

- **API & Admin không đổi** — chỉ frontend chạy SSR.
- `sitemap.xml` / `robots.txt` là **route động của Nuxt** → chỉ hoạt động khi Node SSR chạy (đừng để file tĩnh trùng tên trong `fe/public`).
- Cần `fe/public/og-image.jpg` (1200×630) cho ảnh share mặc định.
- `NUXT_PUBLIC_API_BASE` phải trỏ tới API **công khai** (https://api.shophoadanang.com/api/v1) vì SSR fetch cả phía server lẫn client.
