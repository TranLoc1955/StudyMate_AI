# 05. THIẾT KẾ KIẾN TRÚC HỆ THỐNG (SYSTEM ARCHITECTURE)
## Dự án: StudyMate AI

---

## 1. Tổng quan Kiến trúc Hệ thống (Architectural Overview)

StudyMate AI áp dụng mô hình kiến trúc **Phân tầng hướng dịch vụ (Decoupled Layered & Microservices Architecture)** kết hợp với **Clean Architecture & MVC** tinh gọn. Hệ thống chia tách rõ rệt giữa:
1. **Presentation Layer (Frontend):** Ứng dụng Web thuần (Vanilla HTML5/CSS3/JavaScript ES6).
2. **Business Core Layer (PHP MVC Backend):** Xử lý nghiệp vụ chính, bảo mật, xác thực người dùng, quản trị dữ liệu quan hệ MySQL.
3. **AI & Cognitive Microservice (Python FastAPI):** Chuyên trách các tác vụ tính toán nặng, trích xuất tài liệu đa định dạng, phân đoạn văn bản, vector hóa và điều phối RAG.
4. **Data & Storage Layer:** Cơ sở dữ liệu quan hệ **MySQL 8.0+** kết hợp Cơ sở dữ liệu vector **ChromaDB**.
5. **External Services Layer:** Google Gemini API, Google Calendar API, Telegram Bot API, SMTP Server.

---

## 2. Sơ đồ C4 Container (System Container Diagram)

```mermaid
flowchart TB
    subgraph ClientLayer ["1. Presentation Layer (Client Browser)"]
        Browser["Trình duyệt người dùng\n(HTML5, CSS3, Vanilla JS Modular)"]
    end

    subgraph BackendLayer ["2. Business Application Layer (PHP MVC Core)"]
        WebServer["Web Server (Apache / Nginx)"]
        Router["Front Controller & Router (index.php)"]
        Middleware["Security & Auth Middleware\n(RBAC, CSRF, RateLimiter)"]
        Controllers["MVC Controllers\n(Auth, Document, Chat, Quiz, Task)"]
        Services["Domain Services & Repositories\n(PDO Database Wrapper)"]
    end

    subgraph AILayer ["3. AI & Vector Microservice (Python FastAPI)"]
        FastAPIApp["FastAPI REST Application\n(Port 8000)"]
        DocParser["Text Extractor & OCR Engine\n(pypdf, python-docx, pytesseract)"]
        Chunker["Recursive Text Splitter & Tokenizer"]
        RAGOrchestrator["RAG & Prompt Orchestrator"]
        ProviderInterface["AI Provider Abstract Layer\n(Gemini 1.5 / OpenAI GPT-4o)"]
    end

    subgraph DataLayer ["4. Persistence & Vector Layer"]
        MySQL[("MySQL 8.0 Database\n(Business Data, Chunks Metadata, Logs)")]
        ChromaDB[("ChromaDB Vector Store\n(Document Embeddings 768-dim)")]
        FileStorage["Secure File Storage\n(storage/documents/...)"]
    end

    subgraph ExternalLayer ["5. External Cloud Services"]
        GeminiAPI["Google Gemini API\n(Flash 1.5, Pro 1.5, Text-Embedding-004)"]
        GCalendar["Google Calendar API\n(OAuth 2.0 & Events)"]
        TelegramAPI["Telegram Bot API\n(Alerts & Reminders)"]
        SMTPServer["SMTP Mail Server\n(Activation & Reset Password)"]
    end

    %% Client Interactions
    Browser -->|"HTTP/HTTPS REST API (JSON / FormData)"| WebServer
    WebServer --> Router
    Router --> Middleware
    Middleware --> Controllers
    Controllers --> Services

    %% Backend to Database & Storage
    Services -->|"PDO Prepared Statements (Port 3306)"| MySQL
    Services -->|"Read / Write Files"| FileStorage

    %% Backend to Python FastAPI (Internal Network)
    Controllers -->|"Internal HTTP REST API (X-Internal-Token)"| FastAPIApp

    %% FastAPI to External & Vector Store
    FastAPIApp --> DocParser
    DocParser --> Chunker
    Chunker --> ProviderInterface
    ProviderInterface -->|"Embeddings / Chat Completions"| GeminiAPI
    FastAPIApp --> RAGOrchestrator
    RAGOrchestrator -->|"Cosine Search Query"| ChromaDB
    Chunker -->|"Index Vectors"| ChromaDB

    %% External Integrations from PHP
    Services -->|"HTTPS REST (OAuth2)"| GCalendar
    Services -->|"HTTPS REST"| TelegramAPI
    Services -->|"SMTP (Port 587 / TLS)"| SMTPServer
```

---

## 3. Trách nhiệm của từng Thành phần (Component Responsibilities)

### 3.1. Frontend (Vanilla HTML5 / CSS3 / JavaScript ES6)
- **Kiến trúc:** Xây dựng theo phong cách Module hướng đối tượng (ES6 Classes) không dùng framework nặng.
  - `AppRouter.js`: Điều hướng View và xử lý URL tương thích Single-Page Experience hoặc Multi-Page MVC.
  - `ApiClient.js`: Đóng gói `fetch()` với tự động đính kèm CSRF token, Bearer/Cookie, xử lý lỗi tập trung.
  - `StateManager.js`: Quản lý trạng thái giao diện (Current User, Active Conversation, Dark/Light Mode).
  - `UIComponents/`: Các component tái sử dụng như Modal, Toast Notifications, Pomodoro Clock, Audio Player, Markdown Renderer (`marked.min.js`), KaTeX Math Renderer (`katex.min.js`).
- **Ưu điểm:** Tải trang siêu tốc, dung lượng bundle cực nhẹ, không phát sinh chi phí biên dịch (Zero build step overhead), bảo trì dài hạn.

### 3.2. Backend (Pure PHP MVC 8.2+)
- **Định tuyến & Kiểm soát:**
  - `Front Controller (`index.php`)`: Tiếp nhận toàn bộ request, phân phối qua `Router`.
  - `Middlewares`: Kiểm tra tính hợp lệ của Session/JWT (`AuthMiddleware`), quyền hạn (`RoleMiddleware`: Student hoặc Admin), phòng chống tấn công (`CsrfMiddleware`, `RateLimitMiddleware`).
- **Tầng Controller & Service:**
  - `AuthController`: Đăng ký, đăng nhập, quên mật khẩu, Google OAuth Callback.
  - `DocumentController`: Tiếp nhận upload tệp, xác thực MIME, lưu trữ đĩa, gửi job qua Python Service.
  - `ChatController`: Điều phối hội thoại, kiểm tra quyền truy cập tài liệu trước khi gọi AI.
  - `QuizController`: Khởi tạo và chấm điểm bài thi, lưu kết quả thống kê.
  - `CalendarController`: Xử lý OAuth Google Calendar và trigger đồng bộ hai chiều.
  - `AdminController`: Dashboard thống kê, duyệt tài liệu, giám sát token và audit logs.
- **Tầng Dữ liệu:**
  - Sử dụng **PDO (PHP Data Objects)** thuần, cấu hình chế độ `PDO::ERRMODE_EXCEPTION` và `PDO::ATTR_EMULATE_PREPARES => false` nhằm ngăn ngừa triệt để SQL Injection.
  - Mô hình Repository / Model đơn giản đóng gói các truy vấn CSDL.

### 3.3. AI Microservice (Python FastAPI)
- **Lý do lựa chọn FastAPI:**
  - Hiệu năng cao (dựa trên ASGI / Starlette & Uvicorn), hỗ trợ bất đồng bộ `async/await` bản địa.
  - Hệ sinh thái xử lý văn bản, thị giác máy tính và AI của Python vượt trội: `pypdf`, `python-docx`, `python-pptx`, `pytesseract`, `chromadb`, `google-genai`.
- **Nhiệm vụ chính:**
  1. *Text Extraction:* Đọc file PDF (kể cả PDF dạng bảng), DOCX, PPTX, TXT. Với định dạng ảnh (JPG, PNG), kích hoạt engine OCR để bóc tách văn bản.
  2. *Chunking & Preprocessing:* Cắt văn bản thông minh (Semantic Boundary Splitting) giữ nguyên ngữ cảnh ngữ pháp, loại bỏ ký tự rác.
  3. *Embedding Generation:* Gọi Google Gemini API (`text-embedding-004`) để chuyển đổi chunks thành vectors 768 chiều.
  4. *Vector Indexing & Storage:* Đẩy vector và metadata (`document_id`, `chunk_id`, `page_number`, `user_id`, `visibility`) vào ChromaDB.
  5. *RAG Retrieval & Generation:* Tiếp nhận câu hỏi $\rightarrow$ Vectorize câu hỏi $\rightarrow$ Tìm kiếm Top-K chunks trong ChromaDB có phân quyền $\rightarrow$ Ghép System Prompt $\rightarrow$ Gọi Gemini 1.5 Flash sinh phản hồi có trích dẫn.

### 3.4. AI Provider Abstraction Layer (Lớp trừu tượng nhà cung cấp AI)
Thiết kế theo mẫu thiết kế **Strategy / Factory Pattern** để đảm bảo khả năng mở rộng không phụ thuộc:
```
           +--------------------------+
           |   <<AIProviderInterface>>|
           +--------------------------+
           | + generate_text()        |
           | + generate_embeddings()  |
           | + generate_quiz()        |
           +--------------------------+
                   ^          ^
                   |          |
        +----------+          +----------+
        |                                |
+----------------------+      +----------------------+
| GeminiProvider       |      | OpenAIProvider       |
| (Google Gemini API)  |      | (GPT-4o / O3-mini)   |
+----------------------+      +----------------------+
```
Khi cần chuyển đổi từ Google Gemini sang OpenAI, chỉ cần cập nhật cấu hình `AI_PROVIDER=openai` trong file `.env` mà không phải viết lại logic lõi của hệ thống.

---

## 4. Giao tiếp giữa các Thành phần (Inter-component Communication)

| Cặp giao tiếp | Giao thức | Định dạng dữ liệu | Cơ chế bảo mật |
| :--- | :--- | :--- | :--- |
| **Browser $\leftrightarrow$ PHP Backend** | HTTP/HTTPS | JSON, Multipart FormData | HttpOnly Cookie, CSRF Token, Bearer Token |
| **PHP Backend $\leftrightarrow$ MySQL** | TCP/Socket | SQL qua PDO | Localhost/Private IP, User/Password phân quyền |
| **PHP Backend $\leftrightarrow$ FastAPI** | HTTP/HTTPS (REST) | JSON Payload | Header `X-Internal-Secret-Key`, IP Whitelist (127.0.0.1) |
| **FastAPI $\leftrightarrow$ ChromaDB** | In-process Python API | Python Objects / NumPy arrays | Local storage / Isolated Directory |
| **FastAPI $\leftrightarrow$ Gemini API** | HTTPS REST | JSON | Google API Key (Lưu trong `.env` của Python Service) |
| **PHP $\leftrightarrow$ Google Calendar** | HTTPS REST | JSON | OAuth 2.0 Bearer Access Token (AES-256 encrypted at rest) |
| **PHP $\leftrightarrow$ Telegram API** | HTTPS REST | JSON | Telegram Bot Token |

---

## 5. Tổ chức Cấu trúc Thư mục Dự án (Recommended Project Structure)

```
StudyMateAI/
├── backend/                  # PHP 8.2+ MVC Backend
│   ├── app/
│   │   ├── Controllers/     # AuthController, DocumentController, ChatController...
│   │   ├── Models/          # User, Document, Quiz, Task, Conversation...
│   │   ├── Middlewares/     # AuthMiddleware, RoleMiddleware, CsrfMiddleware...
│   │   ├── Services/        # AIServiceClient, CalendarService, MailService...
│   │   └── Core/            # Router, Database (PDO wrapper), ViewRenderer...
│   ├── config/              # database.php, app.php, security.php
│   ├── public/              # Document Root của Web Server
│   │   ├── index.php        # Front Controller duy nhất
│   │   └── assets/          # CSS, JS thuần, Images, Icons
│   ├── routes/              # api.php, web.php
│   ├── storage/             # Thư mục lưu tệp tải lên (bảo mật, ngoài public)
│   │   └── documents/
│   └── views/               # PHP Templates giao diện
├── frontend/                 # Source giao diện Client (HTML5/CSS3/Vanilla JS)
│   ├── css/                 # styles.css, dashboard.css, components.css
│   ├── js/                  # app.js, router.js, api.js, components/
│   └── pages/               # landing.html, login.html, workspace.html, admin.html
├── ai_service/               # Python FastAPI Microservice
│   ├── app/
│   │   ├── api/             # endpoints: process_doc, rag_chat, quiz_gen
│   │   ├── core/            # config.py, security.py
│   │   ├── services/        # text_extractor.py, chunker.py, vector_store.py
│   │   └── providers/       # base.py, gemini_provider.py, openai_provider.py
│   ├── main.py              # FastAPI Entry Point (Uvicorn)
│   ├── requirements.txt     # Thư viện Python
│   └── .env.example
├── database/                 # CSDL & Migration scripts
│   ├── schema.sql           # Cấu trúc toàn bộ bảng MySQL
│   └── seed.sql             # Dữ liệu khởi tạo (Admin, Danh mục môn học mẫu)
└── docs/                     # Toàn bộ tài liệu phân tích & thiết kế
```
