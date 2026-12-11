# STUDYMATE AI - DEPLOYMENT TROUBLESHOOTING GUIDE

Tài liệu này tổng hợp toàn bộ các sự cố thường gặp trong quá trình đóng gói, triển khai và vận hành hệ thống StudyMate AI trên môi trường Vercel Container + Cloud MySQL (TiDB / Aiven / PlanetScale) + Python AI Service (Render / Railway), kèm nguyên nhân gốc rễ và quy trình khắc phục chi tiết.

---

## MỤC LỤC
1. [Sự cố Vercel Build & Container Runtime](#1-sự-cố-vercel-build--container-runtime)
2. [Sự cố Kết nối Database Cloud (MySQL / TiDB)](#2-sự-cố-kết-nối-database-cloud-mysql--tidb)
3. [Sự cố Python AI Microservice (FastAPI & ChromaDB)](#3-sự-cố-python-ai-microservice-fastapi--chromadb)
4. [Sự cố CORS & Định tuyến Frontend / Backend](#4-sự-cố-cors--định-tuyến-frontend--backend)
5. [Sự cố Gemini API & AI Rate Limits](#5-sự-cố-gemini-api--ai-rate-limits)
6. [Sự cố Phiên đăng nhập (Session) & Lưu trữ File Upload](#6-sự-cố-phiên-đăng-nhập-session--lưu-trữ-file-upload)

---

## 1. Sự cố Vercel Build & Container Runtime

### 1.1 Lỗi: `Error: The deployment contains no functions or static files`
- **Hiện tượng:** Vercel báo lỗi ngay bước Build, deployment bị huỷ.
- **Nguyên nhân:** File `vercel.json` thiếu cấu hình container runtime hoặc Vercel chưa kích hoạt Fluid Compute Container trên project.
- **Cách khắc phục:**
  1. Đảm bảo file `vercel.json` ở root có nội dung:
     ```json
     {
       "$schema": "https://openapi.vercel.sh/vercel.json",
       "framework": "container"
     }
     ```
  2. Đảm bảo file `Dockerfile.vercel` nằm ở thư mục gốc của repository (root).
  3. Kiểm tra file `.vercelignore` không bị vô tình ignore thư mục `public/` hay `app/`.

### 1.2 Lỗi: `Container failed to start: Exit code 1` hoặc `Port binding error`
- **Hiện tượng:** Container khởi tạo xong nhưng lập tức dừng (CrashLoop).
- **Nguyên nhân:** Lệnh CMD trong Dockerfile cố định lắng nghe ở port 80 trong khi Vercel phân bổ cổng động qua biến môi trường `$PORT` (ví dụ: `PORT=3000` hoặc `PORT=8080`).
- **Cách khắc phục:**
  1. Trong `Dockerfile.vercel`, sử dụng biến `$PORT` với fallback:
     ```dockerfile
     ENV PORT=80
     EXPOSE 80
     CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-80} -t public public/index.php"]
     ```
  2. Sử dụng `sh -c` để shell có thể giải phóng biến `$PORT` lúc runtime thay vì dùng exec array `["php", "-S", ...]` tĩnh.

### 1.3 Lỗi: Assets tĩnh (CSS, JS, SVG, Ảnh) trả về 404 hoặc bị execute như PHP script
- **Hiện tượng:** Giao diện bị vỡ font, mất CSS hoặc file `.js` trả về nội dung trang chủ.
- **Nguyên nhân:** Built-in PHP web server chuyển tất cả requests vào `public/index.php` mà không phục vụ file tĩnh.
- **Cách khắc phục:**
  - Đầu file `public/index.php` đã được tích hợp bộ lọc tĩnh:
    ```php
    if (php_sapi_name() === 'cli-server') {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $file = __DIR__ . $path;
        if ($path !== '/' && file_exists($file) && !is_dir($file)) {
            return false; // Để CLI server trực tiếp phục vụ file tĩnh
        }
    }
    ```

---

## 2. Sự cố Kết nối Database Cloud (MySQL / TiDB)

### 2.1 Lỗi: `SQLSTATE[HY000] [2002] Connection timed out` hoặc `Connection refused`
- **Hiện tượng:** Gọi API trả về HTTP 500 với log: `Database connection error: Connection timed out`.
- **Nguyên nhân:**
  1. Biến `DB_HOST` chưa đúng hoặc database cloud chưa mở IP Allowlist.
  2. Database cloud đang ở trạng thái Sleep / Paused (ví dụ: một số instance serverless tự pause sau 24h không hoạt động).
- **Cách khắc phục:**
  1. Vào Dashboard Cloud Database (TiDB Cloud / Aiven / PlanetScale).
  2. Mở mục **Security / IP Allowlist**: Thêm cấu hình `0.0.0.0/0` (Allow all IP) vì Vercel sử dụng IP động toàn cầu.
  3. Kiểm tra biến môi trường trong Vercel Project Settings: `DB_HOST` và `DB_PORT` (TiDB Cloud thường dùng port `4000`, MySQL chuẩn dùng `3306`).

### 2.2 Lỗi: `SQLSTATE[HY000] [9005] SSL connection is required`
- **Hiện tượng:** Kết nối bị server từ chối ngay lập tức do thiếu mã hoá SSL.
- **Nguyên nhân:** Các nhà cung cấp Cloud Database hiện đại (như TiDB Cloud) bắt buộc mọi kết nối từ Internet phải bật SSL/TLS.
- **Cách khắc phục:**
  1. Đảm bảo cấu hình biến môi trường Vercel:
     ```env
     DB_SSL=true
     ```
  2. File `config/database.php` của StudyMate AI đã tự động kích hoạt `PDO::MYSQL_ATTR_SSL_CA` và bỏ qua verify chứng chỉ tự ký (`MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false`) khi chạy container để đảm bảo luôn kết nối thành công.

### 2.3 Lỗi: `SQLSTATE[42000] [1049] Unknown database 'studymate_db'`
- **Hiện tượng:** Kết nối thành công đến host nhưng không thấy database.
- **Nguyên nhân:** Bạn chưa tạo database name trên cloud console hoặc tên database trên biến môi trường bị lệch.
- **Cách khắc phục:**
  1. Mở SQL Shell / DBeaver / Navicat kết nối vào cloud database.
  2. Thực hiện:
     ```sql
     CREATE DATABASE IF NOT EXISTS studymate_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     ```
  3. Import toàn bộ file `database/schema.sql` và `database/seed.sql`.

---

## 3. Sự cố Python AI Microservice (FastAPI & ChromaDB)

### 3.1 Lỗi: `502 Bad Gateway` hoặc `Connection refused to AI Service`
- **Hiện tượng:** Sinh viên click nút "Gửi" trên AI Chat hoặc nút "Sinh Flashcards" thì hệ thống loading rất lâu rồi fallback về RAG PHP.
- **Nguyên nhân:**
  1. Dịch vụ Python trên Render bị **Sleep** do gói Free tier (sau 15 phút không có request sẽ spin down).
  2. Biến `AI_SERVICE_URL` trên Vercel chưa được cập nhật URL public của Render/Railway.
- **Cách khắc phục:**
  1. Truy cập trực tiếp URL Render từ trình duyệt: `https://studymate-ai-service.onrender.com/internal/v1/health` để "đánh thức" (wake up) service (mất khoảng 30-50 giây).
  2. Thiết lập một CronJob định kỳ (miễn phí qua cron-job.org hoặc UptimeRobot) ping vào endpoint `/internal/v1/health` mỗi 10 phút để giữ service luôn hoạt động (Keep-Alive).
  3. Kiểm tra `AI_SERVICE_URL` trên Vercel: Phải bắt đầu bằng `https://` và **không có dấu gạch chéo cuối cùng** (`/`).
     - Chuẩn: `https://studymate-ai-service.onrender.com`
     - Không hợp lệ: `http://localhost:8000` hoặc `https://studymate-ai-service.onrender.com/`

### 3.2 Lỗi: `ChromaDB vector data reset after service restart`
- **Hiện tượng:** Sau khi deploy lại code Python, các tài liệu cũ không tìm thấy embedding trong Chroma.
- **Nguyên nhân:** Thư mục `chroma_data/` nằm trên ổ đĩa ephemeral (tạm thời) của container.
- **Cách khắc phục:**
  1. Trên Render: Gắn Persistent Disk vào mount path `/app/chroma_data`.
  2. Cơ chế Fallback an toàn: StudyMate AI lưu song song toàn bộ Document Chunks và Fallback Vector trong bảng MySQL `document_chunks`. Khi ChromaDB bị mất index, hệ thống tự động fallback tìm kiếm MySQL text keyword + vector mô phỏng mà không làm gián đoạn người dùng.

---

## 4. Sự cố CORS & Định tuyến Frontend / Backend

### 4.1 Lỗi: `Access to XMLHttpRequest at ... from origin ... has been blocked by CORS policy`
- **Hiện tượng:** Gọi API từ browser bị chặn, Console hiện lỗi đỏ CORS.
- **Nguyên nhân:** Header `Access-Control-Allow-Origin` trả về `*` nhưng request lại bật `withCredentials: true`, vi phạm chuẩn bảo mật W3C CORS.
- **Cách khắc phục:**
  - File `app/Middlewares/CorsMiddleware.php` đã được cập nhật chuẩn xác:
    - Nếu request có header `Origin`: Backend phản hồi đúng `Access-Control-Allow-Origin: {Origin_Gửi_Lên}` và `Access-Control-Allow-Credentials: true`.
    - Hỗ trợ đầy đủ methods `GET, POST, PUT, DELETE, PATCH, OPTIONS`.
    - Tự động bắt request `OPTIONS` (Preflight) và trả về HTTP 200 ngay lập tức mà không đi sâu vào router.

### 4.2 Lỗi: `404 Not Found` khi truy cập đường dẫn API trực tiếp trên Vercel
- **Hiện tượng:** Vào `https://your-domain.vercel.app/api/v1/auth/me` thì gặp 404 Vercel.
- **Nguyên nhân:** URL Rewrite bị thiếu hoặc file `public/index.php` chưa được chỉ định làm default catch-all.
- **Cách khắc phục:**
  - Trong Dockerfile:
    `CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-80} -t public public/index.php"]`
    Lệnh này biến `public/index.php` thành router chính thức, chuyển hướng tất cả requests chưa khớp file tĩnh về PHP MVC Router xử lý.

---

## 5. Sự cố Gemini API & AI Rate Limits

### 5.1 Lỗi: `429 Too Many Requests` (Quota Exceeded)
- **Hiện tượng:** Chat AI phản hồi thông báo: *"AI Provider Quota Exceeded. Switching to internal RAG engine."*
- **Nguyên nhân:** Gemini API Free Tier bị giới hạn 15 RPM (Requests Per Minute) hoặc 1,500 RPD (Requests Per Day).
- **Cách khắc phục:**
  1. Lớp `GeminiProvider.php` và Python `GeminiProvider` đã có sẵn cơ chế retry exponential backoff và fallback.
  2. Tạo 1 Google AI Studio API Key mới và cập nhật lại biến `GEMINI_API_KEY` trên Vercel / Render.
  3. Có thể thay thế nhà cung cấp AI sang OpenAI (GPT-4o mini) bằng cách đặt:
     ```env
     AI_PROVIDER=openai
     OPENAI_API_KEY=sk-...
     ```

### 5.2 Lỗi: `Invalid API Key` hoặc `API Key expired`
- **Hiện tượng:** Log trả về HTTP 400 hoặc 403 từ Google Generative Language API.
- **Cách khắc phục:**
  - Kiểm tra xem API Key có khoảng trắng thừa (trailing space) khi copy paste vào Vercel / Render Environment Variables hay không.
  - Test trực tiếp key qua `curl`:
    ```bash
    curl -X POST "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=YOUR_API_KEY" \
         -H "Content-Type: application/json" \
         -d '{"contents":[{"parts":[{"text":"Hello"}]}]}'
    ```

---

## 6. Sự cố Phiên đăng nhập (Session) & Lưu trữ File Upload

### 6.1 Lỗi: Đăng nhập thành công nhưng reload trang bị văng ra (mất phiên)
- **Hiện tượng:** Student đăng nhập thành công, chuyển sang Dashboard thì bị redirect ngược lại trang Login.
- **Nguyên nhân:**
  1. Cookie `PHPSESSID` bị chặn do cấu hình `SameSite` hoặc thiếu cờ `Secure` trên giao thức HTTPS.
  2. Môi trường serverless Vercel có nhiều micro-container; session lưu trên file tạm `/tmp` của container A không chia sẻ sang container B.
- **Cách khắc phục:**
  1. StudyMate AI lưu trữ token định danh ở cả `Cookie` lẫn `localStorage` (`studymate_token` / `studymate_user`).
  2. Frontend `app.js` gửi kèm Bearer Token trong header `Authorization: Bearer <token>` ở mỗi request API.
  3. Cấu hình cookie trong `php.ini` hoặc `session_set_cookie_params`:
     ```php
     session_set_cookie_params([
         'lifetime' => 86400 * 7,
         'path' => '/',
         'secure' => true,
         'httponly' => true,
         'samesite' => 'Lax'
     ]);
     ```

### 6.2 Lỗi: Upload tài liệu báo lỗi `Permission Denied` hoặc file biến mất sau khi deploy lại
- **Hiện tượng:** Upload PDF / Word bị lỗi hoặc sau 1 ngày vào lại thì file không tải về được.
- **Nguyên nhân:** Container Vercel có filesystem chỉ đọc (read-only) ngoại trừ thư mục `/tmp`.
- **Cách khắc phục:**
  1. Trong `Dockerfile.vercel`, cấp quyền ghi cho thư mục lưu trữ:
     ```dockerfile
     RUN mkdir -p /var/www/html/storage/documents \
         && mkdir -p /var/www/html/storage/logs \
         && chmod -R 777 /var/www/html/storage
     ```
  2. Đối với phiên bản sản xuất lâu dài: Sử dụng dịch vụ lưu trữ đám mây tương thích S3 (như Cloudflare R2 - miễn phí 10GB, hoặc AWS S3) bằng cách cấu hình `STORAGE_DRIVER=s3`.

---

## BẢNG TRA CỨU MÃ LỖI NHANH (QUICK ERROR MATRIX)

| Mã Lỗi / Triệu Chứng | Vị Trí Xảy Ra | Nguyên Nhân Phổ Biến | Cách Xử Lý Nhanh |
|:---|:---|:---|:---|
| **502 Bad Gateway** | Vercel Router | Container không bind đúng `$PORT` | Sửa CMD dùng `php -S 0.0.0.0:${PORT:-80}` |
| **SQLSTATE 2002** | PHP Backend | Sai host hoặc IP chưa allowlist | Thêm `0.0.0.0/0` vào IP Allowlist Database Cloud |
| **SSL Connection Required** | Cloud Database | TiDB bắt buộc mã hoá TLS | Đặt biến `DB_SSL=true` trên Vercel |
| **CORS Blocked** | Browser Console | Header Origin mismatch | Kiểm tra `CorsMiddleware.php` đã return đúng Origin |
| **AI 429 Rate Limit** | Gemini API | Hết quota 15 RPM của free tier | Đổi Google API Key mới hoặc chuyển OpenAI Adapter |
| **Service Sleeping** | Render AI Service | Gói free ngủ đông sau 15p | Thiết lập ping định kỳ 10 phút qua UptimeRobot |
| **Missing Driver PDO** | PHP Container | Thiếu extension `pdo_mysql` | Thêm `docker-php-ext-install pdo_mysql` vào Dockerfile |
