# HƯỚNG DẪN CẤU HÌNH BIẾN MÔI TRƯỜNG
## (ENVIRONMENT VARIABLES GUIDE)
### Dự án: StudyMate AI – *Your Personal Intelligent Learning Workspace*

---

## 1. Bảng Tra cứu Biến Môi trường Chi tiết

Dưới đây là danh sách toàn bộ các biến môi trường được mã nguồn StudyMate AI sử dụng. Hãy nhập các biến này vào **Project Settings $\rightarrow$ Environment Variables** trên Vercel:

| Tên Biến (Key) | Giá trị Mẫu | Nguồn Lấy Giá Trị | Bắt buộc | Mục đích Sử dụng |
| :--- | :--- | :--- | :---: | :--- |
| **`APP_ENV`** | `production` | Cố định | **Có** | Đặt môi trường chạy production để kích hoạt cơ chế bảo mật. |
| **`APP_DEBUG`** | `false` | Cố định | **Có** | Ẩn chi tiết lỗi nội bộ để tránh lộ thông tin nhạy cảm. |
| **`APP_URL`** | `https://studymate.vercel.app` | Vercel Deployment URL | **Có** | URL gốc của ứng dụng sau khi deploy. |
| **`APP_SECRET`** | *(Chuỗi 32 ký tự ngẫu nhiên)* | Tự sinh ngẫu nhiên | **Có** | Khóa mã hóa session và chữ ký ứng dụng. |
| **`DB_HOST`** | `gateway01.ap-southeast-1.prod.aws.tidbcloud.com` | Cloud MySQL Provider | **Có** | Địa chỉ máy chủ Cloud MySQL công khai. |
| **`DB_PORT`** | `4000` (hoặc `3306`) | Cloud MySQL Provider | **Có** | Cổng kết nối cơ sở dữ liệu. |
| **`DB_DATABASE`** | `studymate_db` | Cloud MySQL Provider | **Có** | Tên cơ sở dữ liệu đã nạp schema 33 bảng. |
| **`DB_USERNAME`** | `your_mysql_username` | Cloud MySQL Provider | **Có** | Tên tài khoản truy cập cơ sở dữ liệu. |
| **`DB_PASSWORD`** | `your_mysql_password` | Cloud MySQL Provider | **Có** | Mật khẩu truy cập cơ sở dữ liệu. |
| **`DB_SSL`** | `true` | Cố định | **Có** | Bật mã hóa SSL/TLS khi kết nối qua Internet. |
| **`AI_SERVICE_URL`** | `https://studymate-ai.onrender.com` | Hosting Python Service | *Khuyến nghị* | URL HTTPS công khai của Python FastAPI Service. |
| **`AI_INTERNAL_KEY`** | `sm_internal_secure_token_987654321` | Tự đặt bí mật | *Khuyến nghị* | Khóa xác thực header giữa PHP và FastAPI. |
| **`GEMINI_API_KEY`** | `AIzaSy...` | [Google AI Studio](https://aistudio.google.com/) | *Tùy chọn* | Key gọi mô hình Gemini phục vụ RAG và sinh Quiz. |
| **`GOOGLE_CLIENT_ID`**| `123456...apps.googleusercontent.com` | Google Cloud Console | *Tùy chọn* | Client ID cho đồng bộ Google Calendar. |
| **`GOOGLE_CLIENT_SECRET`**| `GOCSPX-...` | Google Cloud Console | *Tùy chọn* | Secret cho đồng bộ Google Calendar. |
| **`TELEGRAM_BOT_TOKEN`**| `123456789:ABC...` | Telegram `@BotFather` | *Tùy chọn* | Token gửi thông báo qua Telegram. |
| **`TELEGRAM_BOT_USERNAME`**| `StudyMateAIBot` | Telegram `@BotFather` | *Tùy chọn* | Tên bot để sinh hướng dẫn liên kết tài khoản. |

---

## 2. Hướng dẫn Thao tác trên Vercel Dashboard

1. Mở dự án StudyMate AI trên Vercel $\rightarrow$ Chọn tab **Settings**.
2. Chọn mục **Environment Variables** ở thanh bên trái.
3. Thêm từng cặp `Key` và `Value`:
   - Chọn cả 3 môi trường: **Production**, **Preview**, và **Development**.
   - Bấm **Save**.
4. **Lưu ý quan trọng:** Sau khi thêm hoặc sửa đổi biến môi trường, bạn bắt buộc phải **Redeploy** lại phiên bản gần nhất để container nạp các biến mới:
   - Vào tab **Deployments** $\rightarrow$ Bấm vào dấu 3 chấm `...` ở bản deploy mới nhất $\rightarrow$ Chọn **Redeploy**.
