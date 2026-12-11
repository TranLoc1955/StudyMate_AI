# KẾ HOẠCH TRIỂN KHAI VERCEL CHO DỰ ÁN STUDYMATE AI
## (VERCEL DEPLOYMENT PLAN)
### Dự án: StudyMate AI – *Your Personal Intelligent Learning Workspace*

---

## 1. Mục tiêu và Định hướng Triển khai

### 1.1 Mục tiêu
Thiết lập phương án triển khai tạm thời hệ thống **StudyMate AI** lên nền tảng **Vercel** để có một URL Internet công khai (`https://studymate-ai.vercel.app`) phục vụ công tác trình diễn sản phẩm (Demo), kiểm thử người dùng thực tế và chia sẻ dự án mà không phá vỡ cấu trúc mã nguồn hiện tại.

### 1.2 Nguyên tắc Bắt buộc
- **Bảo toàn công nghệ:** Giữ nguyên 100% Frontend thuần (HTML5/CSS3/Vanilla JS), PHP 8.1 MVC Backend, MySQL 33 bảng và Python FastAPI Microservice.
- **Không hardcode môi trường:** Tuyệt đối không trỏ về `localhost` hay `127.0.0.1` sau khi triển khai lên Internet.
- **Bảo mật thông tin:** Không commit `.env` hoặc để lộ API Keys/Mật khẩu lên GitHub công khai.

---

## 2. Phân bổ Thành phần Hệ thống (Deployment Allocation)

Do Vercel là nền tảng Serverless & Container có filesystem tạm thời (ephemeral), kiến trúc triển khai được phân bổ tối ưu như sau:

| Thành phần | Nơi Triển khai | Công nghệ & Runtime | Ghi chú Vận hành |
| :--- | :--- | :--- | :--- |
| **Frontend & PHP Backend** | **Vercel** | Vercel Container Runtime (`Dockerfile.vercel`) | Tự động build từ GitHub, phục vụ giao diện tĩnh và định tuyến REST API qua `public/index.php`. |
| **Cơ sở dữ liệu (MySQL)** | **Cloud MySQL** (TiDB Cloud / Aiven / Railway) | MySQL 8.0 Protocol (Port 3306 / 4000) | Lưu trữ vĩnh viễn (persistent), hỗ trợ SSL/TLS, import 33 bảng từ `database/schema.sql`. |
| **AI Microservice (FastAPI)**| **Render / Railway / Koyeb** | Python 3.11 Container (`ai-service/Dockerfile`) | Chạy liên tục (continuous hosting), kết nối Gemini API và quản lý ChromaDB. |
| **Vector Store (ChromaDB)** | **Cloud Host Persistent Disk** | ChromaDB Persistent Client (`chroma_data/`) | Lưu trữ các vector embedding 768 chiều phục vụ RAG. |

---

## 3. Lộ trình Triển khai (Deployment Roadmap)

```mermaid
flowchart TD
    Step1["1. Chuẩn bị Cơ sở dữ liệu Cloud MySQL (TiDB Cloud / Aiven)"]
    Step2["2. Import database/schema.sql & database/seed.sql"]
    Step3["3. Triển khai Python AI Service (Render / Railway)"]
    Step4["4. Chuẩn bị Dockerfile.vercel & vercel.json"]
    Step5["5. Import Repository lên Vercel & Cấu hình Environment Variables"]
    Step6["6. Kích hoạt Deploy & Kiểm tra Health Check (/health)"]
    Step7["7. Nghiệm thu E2E Scenarios trên Live URL"]

    Step1 --> Step2 --> Step3 --> Step4 --> Step5 --> Step6 --> Step7
```

---

## 4. Kế hoạch Dự phòng & Xử lý Rủi ro (Contingency Strategy)

1. **Rủi ro Quá tải / Độ trễ của AI Microservice:**
   - *Biện pháp:* PHP Backend đã được tích hợp sẵn bộ trích xuất nội dung và sinh vector giả lập tất định dự phòng (`fallbackProcessDocument`), hệ thống vẫn hoạt động bình thường ngay cả khi Python service bị sleep.
2. **Rủi ro Mất mát File Upload trên Vercel:**
   - *Biện pháp:* Khuyến nghị tích hợp dịch vụ lưu trữ đám mây (Cloudinary hoặc AWS S3/Cloudflare R2) cho dữ liệu tệp tin dài hạn.
3. **Rollback:**
   - Vercel hỗ trợ Instant Rollback về bất kỳ phiên bản Deployment trước đó chỉ với 1 cú click chuột trong tab *Deployments*.
