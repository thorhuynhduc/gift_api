# Frontend Nuxt SSR — Quà Tết Đà Nẵng (`fe/`)

Chi tiết vận hành frontend `gift.danang.vn`: **Nuxt 3 SSR** (`fe/`) chạy bằng Node service, host Nginx reverse proxy vào.

> Vì sao SSR: SPA render phía client → bot Facebook/Zalo/Google không thấy meta/nội dung. Nuxt SSR render HTML + meta + JSON-LD phía server. Đồng thời bật được `sitemap.xml`/`robots.txt` động và cache SWR (xem `fe/README.md`, `fe/PERFORMANCE.md`).

> Phần này nằm trong quy trình tổng ở [`deploy-production.md`](deploy-production.md) (bước 7.1). Doc này đi sâu vào env, systemd, log & xử lý sự cố của riêng FE.

---

## Kiến trúc

```
Internet → Host Nginx :443
   ├─ gift.danang.vn / www   → proxy_pass http://127.0.0.1:3300   (Node SSR — systemd: gift-nuxt)
   ├─ admin.gift.danang.vn   → static /var/www/gift/admin/dist
   └─ api.gift.danang.vn     → proxy_pass http://127.0.0.1:9100    (Docker Laravel)

Node SSR (fe/)
   └─ node .output/server/index.mjs  — bind 127.0.0.1:3300, env NUXT_PUBLIC_*
        gọi API tại NUXT_PUBLIC_API_BASE (https://api.gift.danang.vn/api/v1)
```

## File trong `deploy/` liên quan

```
deploy/
├── systemd/gift-nuxt.service       # unit chạy Node SSR (WorkingDirectory=/var/www/gift/fe)
├── nginx/gift.danang.vn.conf       # nginx reverse proxy → :3300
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
- Code đã có thư mục `fe/` trong repo (`/var/www/gift/fe`).
- DNS + SSL của `gift.danang.vn` đã hoạt động (làm ở `deploy-production.md`). Tái dùng đúng cert đó.

---

## 1. Build lần đầu

```bash
cd /var/www/gift/fe
npm ci
npm run build        # tạo .output/
```

## 2. Cài systemd service

```bash
cp /var/www/gift/api/deploy/systemd/gift-nuxt.service /etc/systemd/system/gift-nuxt.service
systemctl daemon-reload
systemctl enable --now gift-nuxt
systemctl status gift-nuxt --no-pager
```

> Unit dùng `ExecStart=/usr/bin/node ...` (đúng khi cài Node qua NodeSource). Nếu `which node` cho path khác (vd nvm `/root/.nvm/...`), sửa `ExecStart` trong unit cho khớp rồi `systemctl daemon-reload`.

Kiểm tra Node đã chạy:
```bash
curl -I http://127.0.0.1:3300/        # mong đợi: HTTP/1.1 200
```

### Cấu hình biến môi trường

Service nạp biến theo thứ tự: `Environment=` trong unit, rồi `EnvironmentFile=` (`fe/.env.production`) ghi đè. Sửa cấu hình bằng **một trong hai**:

- **Cách A (khuyến nghị)** — sửa `fe/.env.production`:
  ```
  NUXT_PUBLIC_API_BASE=https://api.gift.danang.vn/api/v1
  NUXT_PUBLIC_SITE_URL=https://gift.danang.vn
  NUXT_PUBLIC_GA_ID=G-XXXXXXXXXX     # dán Measurement ID GA4 (trống = tắt)
  ```
- **Cách B** — sửa `Environment=` trong `/etc/systemd/system/gift-nuxt.service`.

Sau khi sửa: `systemctl restart gift-nuxt`.

> `HOST=127.0.0.1`, `PORT=3300` đặt trong unit — không cần đổi. Đổi cổng thì sửa cả unit lẫn `upstream` trong nginx conf.

## 3. Nginx reverse proxy

`deploy/nginx/gift.danang.vn.conf` đã là bản SSR (proxy → :3300), được cài bởi `install-configs.sh` ở `deploy-production.md`. Nếu cần cài/đổi riêng:

```bash
cp /var/www/gift/api/deploy/nginx/gift.danang.vn.conf \
   /etc/nginx/sites-available/gift.danang.vn.conf
ln -sf /etc/nginx/sites-available/gift.danang.vn.conf \
       /etc/nginx/sites-enabled/gift.danang.vn.conf
nginx -t && systemctl reload nginx
```

## 4. Nghiệm thu

```bash
curl -I https://gift.danang.vn/                      # 200
curl -s https://gift.danang.vn/ | grep -o '<title>[^<]*</title>'
curl -I https://gift.danang.vn/sitemap.xml           # 200, application/xml
curl -s https://gift.danang.vn/robots.txt            # có dòng Sitemap:
curl -I https://gift.danang.vn/trang-khong-ton-tai   # 404
```
Thử share 1 link sản phẩm/blog qua [Facebook Debugger](https://developers.facebook.com/tools/debug/) để chắc og:image/title hiện đúng.

---

## Cập nhật định kỳ (sau khi đã cài xong)

```bash
ssh root@gift.danang.vn "/var/www/gift/api/deploy/scripts/build-fe-nuxt.sh"
```
Script: `git pull` → `npm ci` → `npm run build` → `systemctl restart gift-nuxt` → smoke test `:3300`.
Đã được gọi sẵn trong `deploy-all.sh`.

---

## Vận hành & log

```bash
systemctl status gift-nuxt          # trạng thái
journalctl -u gift-nuxt -f          # log realtime
journalctl -u gift-nuxt -n 100      # 100 dòng gần nhất
systemctl restart gift-nuxt         # restart
```

- **TTFB/CWV**: Nuxt cache HTML bằng SWR (`routeRules`) — lần đầu sau deploy có thể chậm, các lần sau nhanh. Trang `/thanh-toan` không cache.
- **Bộ nhớ**: Node SSR ~150–300MB. VPS KVM4 (8GB) thừa sức chạy cùng Docker API.

## Xử lý sự cố

```bash
# Service không lên: xem log lỗi khởi động
journalctl -u gift-nuxt -n 80 --no-pager
# Cổng 3300 bận?
ss -ltnp | grep 3300
# Build hỏng: build lại tay
cd /var/www/gift/fe && npm ci && npm run build && systemctl restart gift-nuxt
```

---

## Lưu ý

- **API & Admin không đổi** — chỉ frontend chạy SSR.
- `sitemap.xml` / `robots.txt` là **route động của Nuxt** → chỉ hoạt động khi Node SSR chạy (đừng để file tĩnh trùng tên trong `fe/public`).
- Cần `fe/public/og-image.jpg` (1200×630) cho ảnh share mặc định.
- `NUXT_PUBLIC_API_BASE` phải trỏ tới API **công khai** (https://api.gift.danang.vn/api/v1) vì SSR fetch cả phía server lẫn client.
