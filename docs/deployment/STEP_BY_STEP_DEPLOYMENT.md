# HƯỚNG DẪN TRIỂN KHAI ONLINE STUDYMATE AI LÊN VERCEL TỪNG BƯỚC CHI TIẾT
## (STEP-BY-STEP ONLINE DEPLOYMENT GUIDE)

> **Dành cho:** Nhà phát triển, Giảng viên chấm đề tài hoặc Sinh viên muốn đưa hệ thống StudyMate AI lên Internet với một URL công khai hoàn toàn miễn phí.
> 
> **Mô hình triển khai:**
> - **Frontend & PHP MVC Backend:** Vercel Container Runtime (Fluid Compute)
> - **Database quan hệ (MySQL):** TiDB Cloud Serverless (Miễn phí 5GB vĩnh viễn, chuẩn MySQL 8.0)
> - **AI Microservice (FastAPI + ChromaDB):** Render.com (Miễn phí 750h/tháng)
> - **AI Model:** Google Gemini API (Free Tier 15 RPM)

---

## TỔNG QUAN CÁC BƯỚC THỰC HIỆN

```mermaid
flowchart TD
    Step1["BƯỚC 1: Chuẩn bị tài khoản & API Key"] --> Step2["BƯỚC 2: Khởi tạo Cloud MySQL (TiDB Cloud)"]
    Step2 --> Step3["BƯỚC 3: Deploy AI Microservice (Render)"]
    Step3 --> Step4["BƯỚC 4: Đẩy mã nguồn lên GitHub"]
    Step4 --> Step5["BƯỚC 5: Import & Cấu hình trên Vercel"]
    Step5 --> Step6["BƯỚC 6: Deploy & Kiểm thử nghiệm thu"]
    Step6 --> Step7["BƯỚC 7: Thiết lập Keep-Alive (UptimeRobot)"]
```

---

## BƯỚC 1: CHUẨN BỊ TÀI KHOẢN VÀ API KEYS

Trước khi bắt đầu, bạn cần đăng ký 4 tài khoản miễn phí sau (chỉ mất khoảng 5 phút):

1. **GitHub** ([github.com](https://github.com)): Nơi lưu trữ mã nguồn dự án.
2. **Vercel** ([vercel.com](https://vercel.com)): Đăng nhập bằng tài khoản GitHub vừa tạo.
3. **TiDB Cloud** ([tidbcloud.com](https://tidbcloud.com)): Đăng ký tài khoản miễn phí để nhận 5GB Cloud MySQL có hỗ trợ SSL.
4. **Render** ([render.com](https://render.com)): Đăng ký bằng GitHub để host Python FastAPI Service.
5. **Google AI Studio** ([aistudio.google.com](https://aistudio.google.com)): Bấm nút **Get API key** để lấy miễn phí 1 Google Gemini API Key. Lưu lại key này có dạng: `AIzaSy...`.

---

## BƯỚC 2: KHỞI TẠO CLOUD MYSQL (TIDB CLOUD) & IMPORT DỮ LIỆU

### 2.1 Tạo cụm Database miễn phí
1. Đăng nhập vào [TiDB Cloud Console](https://tidbcloud.com/console/clusters).
2. Bấm nút **Create Cluster**.
3. Chọn gói **Serverless (Free)**.
4. Chọn nhà cung cấp hạ tầng và vùng gần Việt Nam nhất: **AWS / Singapore (`ap-southeast-1`)**.
5. Bấm **Create**. Cluster sẽ sẵn sàng sau khoảng 15-30 giây.

### 2.2 Lấy thông tin kết nối và Mở IP Allowlist
1. Trên giao diện cụm vừa tạo, bấm **Connect**.
2. Chọn phương thức kết nối: **General / MySQL Client**.
3. Bấm **Reset Password** để đặt mật khẩu mạnh (Ví dụ: `StudyMate@Pass2026`). **Lưu lại mật khẩu này!**
4. Màn hình sẽ hiển thị các thông tin:
   - **Host:** `gateway01.ap-southeast-1.prod.aws.tidbcloud.com` (ví dụ)
   - **Port:** `4000`
   - **User:** `xxxxxx.root`
   - **Database:** `test` (hoặc tạo mới `studymate_db`)
5. **Quan trọng - Cấu hình IP Allowlist:**
   - Vào tab **Security** -> **IP Access List**.
   - Thêm quy tắc: `0.0.0.0/0` (Allow Access from Anywhere) để Vercel và Render kết nối được.

### 2.3 Tạo Database và Import Schema + Seed
Bạn có thể dùng công cụ **SQL Shell** trực tiếp trên TiDB Cloud Web Console hoặc mở phần mềm máy tính (như DBeaver, HeidiSQL, Navicat, MySQL Workbench):

1. Chạy câu lệnh tạo Database:
   ```sql
   CREATE DATABASE IF NOT EXISTS studymate_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE studymate_db;
   ```
2. Mở file `database/schema.sql` trong mã nguồn StudyMate AI: Copy toàn bộ nội dung và dán vào cửa sổ SQL chạy thực thi (F8 hoặc Execute). -> Tạo thành công 33 bảng.
3. Mở file `database/seed.sql`: Copy toàn bộ nội dung và dán vào cửa sổ SQL chạy thực thi -> Nạp dữ liệu mẫu ban đầu (admin, student, môn học, flashcards, quizzes).

---

## BƯỚC 3: TRIỂN KHAI PYTHON AI SERVICE TRÊN RENDER

AI Service đảm nhiệm xử lý trích xuất văn bản nâng cao, chia chunk thông minh, sinh vector embedding và lưu trữ ChromaDB.

1. Đăng nhập vào [Render Dashboard](https://dashboard.render.com/).
2. Bấm nút **New +** ở góc trên bên phải -> Chọn **Web Service**.
3. Kết nối với repository GitHub của dự án StudyMate AI.
4. Cấu hình thông số Web Service:
   - **Name:** `studymate-ai-service`
   - **Region:** `Singapore (Southeast Asia)`
   - **Language / Runtime:** `Docker`
   - **Dockerfile Path:** `ai-service/Dockerfile` (hoặc Docker context `ai-service`)
   - **Instance Type:** `Free` (0.1 CPU, 512 MB RAM)
5. Mở rộng phần **Environment Variables** (Biến môi trường) và thêm các giá trị:
   ```env
   GEMINI_API_KEY=AIzaSy... (API Key lấy ở Bước 1)
   INTERNAL_API_KEY=sm_sec_prod_99887766554433221100
   CHROMA_PERSIST_DIRECTORY=chroma_data
   PORT=8000
   ```
6. Bấm **Create Web Service**.
7. Render sẽ tự động pull Dockerfile, cài đặt Python 3.11, ChromaDB, FastAPI và khởi chạy. Quá trình mất khoảng 3 - 5 phút.
8. Sau khi có trạng thái **Live**, copy URL dịch vụ (Ví dụ: `https://studymate-ai-service.onrender.com`).
9. **Kiểm tra nhanh:** Mở tab mới trên trình duyệt vào:
   `https://studymate-ai-service.onrender.com/internal/v1/health`
   -> Nếu thấy JSON `{"status":"ok","chroma":"ready","gemini":"ready"}` là thành công 100%!

---

## BƯỚC 4: ĐẨY MÃ NGUỒN LÊN GITHUB

Mã nguồn hiện tại trong thư mục dự án đã có đầy đủ `Dockerfile.vercel`, `vercel.json`, `.vercelignore`, `.gitignore`.

1. Mở PowerShell / Terminal tại thư mục gốc của dự án:
   ```powershell
   # Kiểm tra trạng thái git
   git status

   # Thêm toàn bộ file mới vào git
   git add .

   # Commit với thông điệp rõ ràng
   git commit -m "feat: complete Vercel Container deployment configuration and production docs"

   # Tạo repository mới trên GitHub (ví dụ: studymate-ai) và push lên:
   git remote add origin https://github.com/<your-username>/studymate-ai.git
   git branch -M main
   git push -u origin main
   ```

*(Lưu ý: File `.gitignore` đã tự động ngăn chặn file `.env` chứa mật khẩu cá nhân không bị đẩy lên GitHub, đảm bảo an toàn tuyệt đối).*

---

## BƯỚC 5: TẠO PROJECT TRÊN VERCEL VÀ CẤU HÌNH BIẾN MÔI TRƯỜNG

1. Mở [Vercel Dashboard](https://vercel.com/dashboard).
2. Bấm nút **Add New...** -> Chọn **Project**.
3. Tìm repository `studymate-ai` vừa push lên và bấm **Import**.
4. Tại phần **Configure Project**:
   - **Project Name:** `studymate-ai` (hoặc tên tuỳ thích).
   - **Framework Preset:** Giữ mặc định (Vercel tự động nhận file `Dockerfile.vercel`).
   - **Root Directory:** `./` (Thư mục gốc).
5. Mở mục **Environment Variables** và nhập đầy đủ các biến môi trường sau (Copy-paste chính xác):

| Key | Giá trị mẫu | Ghi chú |
|:---|:---|:---|
| `APP_ENV` | `production` | Bật chế độ sản xuất |
| `APP_DEBUG` | `false` | Tắt debug chi tiết để bảo mật |
| `APP_URL` | `https://studymate-ai.vercel.app` | URL Vercel được cấp (sửa lại sau khi deploy nếu cần) |
| `DB_CONNECTION` | `mysql` | Driver kết nối MySQL |
| `DB_HOST` | `gateway01.ap-southeast-1.prod.aws.tidbcloud.com` | Hostname từ TiDB Cloud |
| `DB_PORT` | `4000` | Port TiDB Cloud |
| `DB_DATABASE` | `studymate_db` | Tên Database đã tạo ở Bước 2 |
| `DB_USERNAME` | `xxxxxx.root` | Username từ TiDB Cloud |
| `DB_PASSWORD` | `StudyMate@Pass2026` | Mật khẩu database đã đặt |
| `DB_SSL` | `true` | Bắt buộc bật SSL cho TiDB |
| `AI_SERVICE_URL` | `https://studymate-ai-service.onrender.com` | URL Render đã copy ở Bước 3 (không có gạch chéo cuối) |
| `AI_INTERNAL_KEY` | `sm_sec_prod_99887766554433221100` | Phải trùng với key đặt bên Render |
| `AI_PROVIDER` | `gemini` | Nhà cung cấp AI mặc định |
| `GEMINI_API_KEY` | `AIzaSy...` | Gemini API Key |
| `JWT_SECRET` | `sm_jwt_secret_key_prod_abcdef1234567890_vercel` | Chuỗi bảo mật mã hoá token |

6. Bấm nút **Deploy** màu xanh ở dưới cùng.

---

## BƯỚC 6: THEO DÕI DEPLOY VÀ KIỂM TRA NGHIỆM THU

1. Vercel sẽ tự động kích hoạt tiến trình Fluid Compute Container:
   - Tải base image `php:8.2-cli-alpine`.
   - Cài đặt extensions: `pdo_mysql`, `mbstring`, `zip`, `fileinfo`.
   - Sao chép toàn bộ mã nguồn vào `/var/www/html`.
   - Khởi chạy built-in server trên cổng `$PORT`.
2. Sau khoảng 60-90 giây, màn hình hiển thị pháo hoa chúc mừng: **Congratulations! Your project is deployed.**
3. Bấm vào nút **Visit** hoặc link domain Vercel (ví dụ: `https://studymate-ai.vercel.app`).

### Các bước kiểm tra nhanh tại chỗ:
1. **Kiểm tra Health Check Hệ thống:**
   Mở: `https://your-domain.vercel.app/health`
   -> Kiểm tra xem trạng thái trả về có đầy đủ `"status": "healthy"`, `"database": {"status": "connected"}` không.
2. **Kiểm tra Landing Page:**
   Trang chủ hiển thị đẹp mắt, phong cách Minimalist Monochrome, font rõ ràng, click cuộn mượt mà.
3. **Kiểm tra Đăng nhập:**
   Bấm nút **Đăng nhập** trên góc phải:
   - Nhập tài khoản sinh viên mẫu: `student@studymate.edu.vn` / `Password123@`
   - Hệ thống chuyển vào **Student Workspace**.
4. **Kiểm tra Chat AI RAG:**
   - Vào mục **Trợ lý AI**.
   - Gõ câu hỏi hỏi đáp bài tập: Hệ thống gọi Gemini API và phản hồi tức thì với trích dẫn rõ ràng.
5. **Kiểm tra Admin Dashboard:**
   - Đăng xuất tài khoản sinh viên.
   - Đăng nhập tài khoản quản trị: `admin@studymate.edu.vn` / `AdminPassword123@`
   - Truy cập trang tổng quan quản trị xem số liệu hệ thống.

---

## BƯỚC 7: THIẾT LẬP KEEP-ALIVE CHO GÓI MIỄN PHÍ (TÙY CHỌN KHUYÊN DÙNG)

Dịch vụ Render gói Free sẽ tự động "ngủ đông" (sleep) nếu không có yêu cầu nào trong 15 phút. Khi người dùng đầu tiên truy cập, Render sẽ mất 30-50 giây để khởi động lại.

Để hệ thống luôn phản hồi tức thì 24/7 mà vẫn hoàn toàn miễn phí:
1. Đăng ký tài khoản miễn phí tại [uptimerobot.com](https://uptimerobot.com/) hoặc [cron-job.org](https://cron-job.org/).
2. Tạo 1 Monitor mới:
   - **Monitor Type:** `HTTP(s)`
   - **Friendly Name:** `StudyMate AI Service Keep-Alive`
   - **URL:** `https://studymate-ai-service.onrender.com/internal/v1/health`
   - **Monitoring Interval:** Mỗi `10 minutes` (10 phút).
3. Bấm **Create Monitor**. Giờ đây dịch vụ AI của bạn sẽ luôn luôn thức và sẵn sàng phục vụ bất cứ lúc nào!

---

## TỔNG KẾT THÔNG TIN ĐĂNG NHẬP MẪU SAU KHI DEPLOY

Sau khi hoàn tất toàn bộ các bước, bạn có thể gửi link sản phẩm cho người khác cùng trải nghiệm với thông tin:

- **Địa chỉ Website:** `https://your-project.vercel.app`
- **Tài khoản Sinh viên (Student Workspace):**
  - Email: `student@studymate.edu.vn`
  - Mật khẩu: `Password123@`
- **Tài khoản Quản trị viên (Admin Dashboard):**
  - Email: `admin@studymate.edu.vn`
  - Mật khẩu: `AdminPassword123@`
- **Public API Documentation & Health Check:**
  - `https://your-project.vercel.app/health`
  - `https://your-project.vercel.app/api/v1/health`
