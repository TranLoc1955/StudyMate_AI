# HƯỚNG DẪN TRIỂN KHAI PYTHON AI MICROSERVICE
## (PYTHON AI SERVICE DEPLOYMENT GUIDE)
### Dự án: StudyMate AI – *Your Personal Intelligent Learning Workspace*

---

## 1. Tổng quan về Dịch vụ AI (AI Microservice)

- Dịch vụ AI của StudyMate AI được xây dựng bằng **Python 3.11** kết hợp **FastAPI** và lưu trữ vector trong **ChromaDB**.
- Dịch vụ đảm nhiệm các tác vụ:
  1. Trích xuất văn bản từ tệp tin giáo trình (PDF, DOCX, TXT).
  2. Phân đoạn văn bản thành các chunks 800 ký tự (overlap 150 ký tự).
  3. Tạo vector embeddings 768 chiều.
  4. Lưu trữ và tìm kiếm vector tương đồng phục vụ hỏi đáp RAG.
  5. Tự động sinh đề thi trắc nghiệm kèm giải thích.

---

## 2. Lựa chọn Nền tảng Triển khai (Hosting Platform)

Do ChromaDB cần ghi dữ liệu vector vào đĩa cứng (Persistent Storage) và FastAPI cần chạy như một tiến trình HTTP liên tục (daemon), chúng ta triển khai `ai-service/` lên một dịch vụ Cloud Hosting miễn phí hỗ trợ Docker Container:

| Nền tảng | Gói Miễn Phí | Hỗ Trợ Dockerfile | Khuyến Nghị |
| :--- | :--- | :---: | :---: |
| **Render** ([render.com](https://render.com/)) | Miễn phí (Free Web Service) | Có (Tự động nhận `Dockerfile`) | ⭐ **KHUYẾN NGHỊ SỐ 1** |
| **Railway** ([railway.app](https://railway.app/)) | $5 free credit | Có | Khuyến nghị số 2 |
| **Koyeb** ([koyeb.com](https://www.koyeb.com/)) | Miễn phí 1 nano instance | Có | Khuyến nghị số 3 |

---

## 3. Hướng dẫn Triển khai Từng Bước trên Render (Khuyên Dùng)

### Bước 1: Chuẩn bị Source Code trên GitHub
Đảm bảo bạn đã push thư mục `ai-service/` lên repository GitHub của bạn (trong đó đã có sẵn `ai-service/Dockerfile` và `ai-service/requirements.txt`).

### Bước 2: Tạo Web Service mới trên Render
1. Đăng nhập vào [https://render.com/](https://render.com/) bằng tài khoản GitHub.
2. Tại Dashboard, nhấn nút **New +** $\rightarrow$ Chọn **Web Service**.
3. Chọn Repository GitHub của bạn $\rightarrow$ Bấm **Connect**.

### Bước 3: Cấu hình Web Service
Render sẽ yêu cầu nhập các thông tin sau:
- **Name:** `studymate-ai-service`
- **Region:** `Singapore (Southeast Asia)` (để có tốc độ phản hồi nhanh nhất).
- **Branch:** `main` (hoặc nhánh bạn đang sử dụng).
- **Root Directory:** Nhập `ai-service` (Render sẽ chỉ build thư mục này).
- **Runtime:** Chọn **Docker** (Render sẽ tự động dùng `ai-service/Dockerfile`).
- **Instance Type:** Chọn **Free** ($0/tháng).

### Bước 4: Thiết lập Biến Môi trường (Environment Variables)
Cuộn xuống phần **Environment Variables**, thêm các biến sau:
1. `AI_INTERNAL_KEY`: `sm_internal_secure_token_987654321` (bắt buộc, dùng để xác thực request từ PHP).
2. `GEMINI_API_KEY`: *(Nhập API Key của bạn từ [Google AI Studio](https://aistudio.google.com/))*.
3. `AI_DEFAULT_PROVIDER`: `gemini`
4. `DEFAULT_GEMINI_MODEL`: `gemini-1.5-flash`

Nhấn **Create Web Service**. Render sẽ tự động kéo Dockerfile về build và khởi chạy trong khoảng 2 - 3 phút.

### Bước 5: Kiểm tra Sức khỏe Dịch vụ (Health Check)
Khi Render báo trạng thái **Live**, bạn sẽ nhận được một địa chỉ URL công khai (ví dụ: `https://studymate-ai-service.onrender.com`).

Mở trình duyệt truy cập:
```
https://studymate-ai-service.onrender.com/internal/v1/health
```
Nếu màn hình hiển thị:
```json
{
  "status": "healthy",
  "service": "StudyMate AI FastAPI Service",
  "provider": "Gemini 1.5",
  "vector_store": "ChromaDB Persistent"
}
```
$\rightarrow$ **AI Microservice đã hoạt động hoàn hảo 100%!**

---

## 4. Liên kết với Vercel

Sau khi có URL công khai từ Render, bạn quay lại Vercel Dashboard:
- Thêm biến môi trường:
  - `AI_SERVICE_URL` = `https://studymate-ai-service.onrender.com`
- Bấm **Redeploy** trên Vercel để PHP Backend kết nối trực tiếp với dịch vụ AI trên Render.
