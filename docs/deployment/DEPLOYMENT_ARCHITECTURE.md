# KIẾN TRÚC TRIỂN KHAI VẬT LÝ HỆ THỐNG
## (PHYSICAL DEPLOYMENT ARCHITECTURE)
### Dự án: StudyMate AI – *Your Personal Intelligent Learning Workspace*

---

## 1. Sơ đồ Luồng Mạng & Tương tác Dịch vụ (Network Topology)

```mermaid
flowchart TB
    subgraph Users ["Client Side (End Users)"]
        Browser["Trình duyệt Web (Desktop / Mobile)\nhttps://studymate.vercel.app"]
    end

    subgraph VercelCloud ["Vercel Global Edge Network"]
        VercelEdge["Vercel Edge Gateway / CDN (HTTPS SSL)"]
        VercelContainer["Vercel Fluid Compute Container\n(Dockerfile.vercel / PHP 8.2-cli-alpine)\nPort $PORT"]
        StaticAssets["Static Files (/assets/*, /index.html)"]
        PHPRouter["PHP MVC Router (/api/* -> public/index.php)"]
    end

    subgraph CloudDB ["External Managed Database (Cloud MySQL)"]
        MySQLInstance[("Cloud MySQL 8.0 Instance\n(TiDB Cloud / Aiven / Railway)\nPort 4000 / 3306\nSSL Encrypted")]
    end

    subgraph ExternalAI ["Continuous Hosting Host (Render / Railway)"]
        FastAPIService["Python 3.11 FastAPI Microservice\n(ai-service/Dockerfile)\nhttps://studymate-ai.onrender.com"]
        ChromaStore[("ChromaDB Persistent Volume\n/app/chroma_data")]
    end

    subgraph ExternalAPIs ["AI Provider & OAuth"]
        GeminiAPI["Google Gemini 1.5 Flash API\nhttps://generativelanguage.googleapis.com"]
        GoogleAuth["Google Calendar OAuth 2.0\nhttps://accounts.google.com"]
        TelegramAPI["Telegram Bot API\nhttps://api.telegram.org"]
    end

    Browser -->|HTTPS Request| VercelEdge
    VercelEdge -->|Static Assets| StaticAssets
    VercelEdge -->|Dynamic & API Requests| VercelContainer
    VercelContainer --> PHPRouter

    PHPRouter -->|PDO MySQL (SSL)| MySQLInstance
    PHPRouter -->|Internal REST (HTTPS / Header Key)| FastAPIService
    
    FastAPIService --> ChromaStore
    FastAPIService -->|Embeddings & Chat| GeminiAPI

    PHPRouter -.->|OAuth 2.0 Sync| GoogleAuth
    PHPRouter -.->|Bot OTP Verify| TelegramAPI
```

---

## 2. Chi tiết Các Thành phần Kiến trúc

### 2.1 Tầng Frontend & PHP Backend (Vercel Container)
- **Container Image:** `php:8.2-cli-alpine` siêu nhẹ (~65MB), khởi động trong dưới 1 giây.
- **Port Binding:** Đọc động biến môi trường `$PORT` do Vercel cấp phát khi khởi động container (`php -S 0.0.0.0:${PORT:-80} -t public public/index.php`).
- **Xử lý Tệp tĩnh:** Request tài nguyên CSS, JS, hình ảnh được phục vụ trực tiếp qua PHP CLI Server, không qua overhead của Nginx/Apache.
- **Xử lý REST API:** Mọi endpoint `/api/*` được chuyển tiếp vào `public/index.php`, áp dụng middleware CORS, Auth và Role trước khi tới Controller.

### 2.2 Tầng Dữ liệu Nghiệp vụ (Cloud MySQL)
- Thay thế máy chủ MySQL localhost của XAMPP bằng một cụm Cloud MySQL có địa chỉ IP/Domain công khai.
- **Bảo mật kết nối:** Bắt buộc sử dụng mã hóa SSL/TLS qua cờ cấu hình `DB_SSL=true`.
- **Đảm bảo tính toàn vẹn:** Cấu trúc 33 bảng giữ nguyên 100%, không cần thay đổi bất kỳ câu lệnh SQL hay Model nào trong mã nguồn PHP.

### 2.3 Tầng Trí tuệ Nhân tạo & RAG (Python FastAPI Microservice)
- Được đóng gói bằng `ai-service/Dockerfile` và triển khai trên máy chủ container chạy liên tục (như Render hoặc Railway).
- Giao tiếp với PHP Backend qua giao thức HTTPS bảo mật với header xác thực:
  ```http
  X-Internal-Secret-Key: sm_internal_secure_token_987654321
  ```
- **Bộ nhớ Vector:** ChromaDB được lưu trữ trực tiếp trên đĩa cứng gắn ngoài (Persistent Volume) của container Python, đảm bảo các tài liệu đã chunking và embedding không bị mất đi khi service khởi động lại.
