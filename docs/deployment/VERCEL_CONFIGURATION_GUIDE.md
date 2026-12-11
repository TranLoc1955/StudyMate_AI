# HƯỚNG DẪN CẤU HÌNH VERCEL CHI TIẾT
## (VERCEL CONFIGURATION GUIDE)
### Dự án: StudyMate AI – *Your Personal Intelligent Learning Workspace*

---

## 1. Vai trò của Các File Cấu hình Vercel

Dự án StudyMate AI sử dụng tính năng **Vercel Container Runtime** chính thức của Vercel để chạy trọn vẹn Frontend và PHP Backend MVC mà không cần chuyển đổi mã nguồn sang Node.js.

### 1.1 File `Dockerfile.vercel`
- **Mục đích:** Khi Vercel phát hiện file có tên `Dockerfile.vercel` ở thư mục gốc của repository, nó sẽ **ưu tiên tuyệt đối** kích hoạt Container Runtime thay vì cố gắng nhận diện framework mặc định.
- **Nội dung cấu hình:**
  ```dockerfile
  FROM php:8.2-cli-alpine

  RUN apk add --no-cache \
      curl libzip-dev libpng-dev oniguruma-dev bash \
      && docker-php-ext-install -j$(nproc) \
      pdo_mysql mbstring zip fileinfo

  WORKDIR /app
  COPY . /app

  RUN mkdir -p /app/storage/documents /app/storage/logs \
      && chmod -R 777 /app/storage

  ENV PORT=80
  EXPOSE 80 3000

  CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-80} -t public public/index.php"]
  ```
- **Nguyên lý hoạt động:**
  1. Base image là Alpine Linux với PHP 8.2 tinh gọn, bảo mật cao.
  2. Cài đặt các extension bắt buộc: `pdo_mysql` (kết nối database), `mbstring` (xử lý chuỗi UTF-8 tiếng Việt), `fileinfo` (kiểm tra MIME tải tệp an toàn).
  3. Khởi động Web Server lắng nghe trên cổng `$PORT` do Vercel cấp phát động.

---

### 1.2 File `vercel.json`
- **Mục đích:** Khai báo cấu hình dự án chuẩn hóa theo schema của Vercel:
  ```json
  {
    "$schema": "https://openapi.vercel.sh/vercel.json",
    "framework": "container",
    "buildCommand": null,
    "outputDirectory": null
  }
  ```
- **Giải thích:**
  - `framework: "container"`: Thông báo cho trình biên dịch Vercel biết dự án sử dụng Container preset.
  - `buildCommand: null`: Bỏ qua các lệnh build của Node.js (như `npm run build`), để Dockerfile tự đảm nhiệm toàn bộ quá trình đóng gói.

---

### 1.3 File `.vercelignore`
- **Mục đích:** Loại trừ các thư mục không cần thiết để giảm thời gian build và tối ưu kích thước container:
  - Bỏ qua `.git`, `.env` (chống lộ bí mật).
  - Bỏ qua các tệp logs và tài liệu upload mẫu cục bộ.
  - Bỏ qua thư mục `tests/`.

---

## 2. Các Bước Cấu hình trên Vercel Dashboard

1. Đăng nhập vào [Vercel Dashboard](https://vercel.com/).
2. Chọn **Add New...** $\rightarrow$ **Project**.
3. Chọn Repository GitHub của dự án StudyMate AI và nhấn **Import**.
4. Tại phần **Configure Project**:
   - **Project Name:** `studymate-ai` (hoặc tên tùy chọn).
   - **Framework Preset:** Giữ mặc định (Vercel sẽ tự động chọn *Other / Container* dựa trên `Dockerfile.vercel`).
   - **Root Directory:** `./` (Thư mục gốc).
5. Mở rộng phần **Environment Variables** để nhập các biến môi trường (xem chi tiết tại [`ENVIRONMENT_VARIABLES_GUIDE.md`](./ENVIRONMENT_VARIABLES_GUIDE.md)).
6. Nhấn nút **Deploy**.
