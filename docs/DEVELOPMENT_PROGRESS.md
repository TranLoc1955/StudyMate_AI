# TIẾN ĐỘ PHÁT TRIỂN HỆ THỐNG (DEVELOPMENT PROGRESS)
## Dự án: StudyMate AI (*Your Personal Intelligent Learning Workspace*)

Tài liệu này ghi nhận nhật ký hoàn thành toàn diện hệ thống từ Phase 1 đến Phase 11 tuân thủ đầy đủ đặc tả kỹ thuật Prompt 01 và kiến trúc công nghệ Prompt 02.

---

## 1. Trạng thái Tổng quan theo Module (100% Hoàn thành)

| Module / Phân hệ | Mục tiêu chính | Trạng thái | Ghi chú & Kiểm thử |
| :--- | :--- | :---: | :--- |
| **Phase 1: Project Foundation** | MVC Core, Routing, PDO, Logging, REST Envelope, Base classes, Env setup | **HOÀN THÀNH (100%)** | Đã kiểm thử `tests/test_phase1.php` PASSED. Cấu trúc MVC PHP 8.1 thuần không dùng framework. |
| **Phase 2: Auth & Authorization** | Register, Login, Session/Token, Password bCrypt (cost 12), RBAC, Google OAuth prep | **HOÀN THÀNH (100%)** | Đã kiểm thử `tests/test_phase2_auth.php` PASSED. Phân quyền Student vs Admin chặt chẽ. |
| **Phase 3: Public Web & Workspace** | Landing Page, Minimalist Monochrome UI, Navigation, AI Demo limit (5 query/ngày), Dashboard | **HOÀN THÀNH (100%)** | Giao diện Single Page App thuần HTML5/CSS3/Vanilla JS, không framework nặng. |
| **Phase 4: Knowledge Library** | Upload đa định dạng (PDF/DOCX/PPTX/TXT), Phân loại ngành/môn/chương, Public moderation | **HOÀN THÀNH (100%)** | Kiểm tra MIME an toàn qua finfo, tự động trích xuất nội dung và sinh vector chunks. |
| **Phase 5: Python AI Service & RAG**| FastAPI, Gemini API Adapter, Text parsing, Chunking (800 char/150 overlap), ChromaDB, Internal Key | **HOÀN THÀNH (100%)** | Microservice tại `ai-service/` chạy port 8000. `tests/test_ai_service.py` PASSED 100%. |
| **Phase 6: AI Learning Assistant** | 3 Modes (General, Doc-based, Exercise Tutor), RAG Citations (Tên tài liệu & số trang) | **HOÀN THÀNH (100%)** | Đối chiếu giáo trình, sinh trích dẫn `[Tài liệu, Trang X]`, lưu lịch sử hội thoại. |
| **Phase 7: Smart Quiz & Flashcards**| AI Quiz gen, Auto-grading, Topic analytics radar/bars, Thuật toán SuperMemo-2 (SM-2) | **HOÀN THÀNH (100%)** | Tự động chấm điểm, tính điểm mạnh/yếu, flashcard flip 3D và tự tính chu kỳ ôn tập. |
| **Phase 8: Study Productivity** | Planner, Task Kanban CRUD, Pomodoro Clock 25/5/15 với Audio Beep, Markdown Notes | **HOÀN THÀNH (100%)** | Ghi nhận phiên tập trung vào bảng `study_sessions`, lưu ghi chú Markdown riêng tư. |
| **Phase 9: AI Analytics & Roadmaps**| Goal setting, AI Roadmap 4 Milestones, 7-day study chart, Adaptive suggestions | **HOÀN THÀNH (100%)** | Tự động phân tích kết quả học tập và tạo lộ trình cải thiện điểm yếu học phần. |
| **Phase 10: Integrations & Notifs** | Google Calendar 2-way sync, In-app Notification drawer, Telegram OTP sync | **HOÀN THÀNH (100%)** | Notification center realtime trong Workspace, cài đặt kênh nhận thông báo. |
| **Phase 11: Admin Dashboard** | Moderation UI, User management (Khóa/Mở), AI usage audit (Token tracking), Settings | **HOÀN THÀNH (100%)** | Khu vực quản trị riêng biệt cho Admin, duyệt/từ chối tài liệu có lưu lý do. |

---

## 2. Thông số Môi trường & Cơ sở dữ liệu

- **PHP Runtime:** PHP 8.1.25 (CLI, PDO, pdo_mysql, curl, mbstring, session, openssl).
- **RDBMS:** MariaDB / MySQL 10.4.32 on `127.0.0.1:3306`.
- **Database Name:** `studymate_db` (33 bảng, charset `utf8mb4_unicode_ci`).
- **Python Runtime:** Python 3.11.9 (`L:\python311\python.exe`) with FastAPI, Uvicorn, ChromaDB 0.4.24, Pypdf, Python-docx.
- **Frontend Paradigm:** HTML5, CSS3, Pure Vanilla JavaScript (Modern SaaS Minimalist Monochrome).
- **AI Microservice:** Python FastAPI (`http://127.0.0.1:8000`) giao tiếp bảo mật qua header `X-Internal-Secret-Key`.
- **Web Server:** PHP Built-in Server (`http://127.0.0.1:8088`).

---

## 3. Danh sách Tài khoản Mặc định

| Vai trò | Email đăng nhập | Mật khẩu | Quyền hạn |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (Admin)** | `admin@studymate.ai` | `StudyMate@2026` | Quản trị toàn hệ thống, duyệt tài liệu công khai, quản lý người dùng, xem audit logs AI |
| **Sinh viên 1 (Student)** | `student@studymate.ai` | `StudyMate@2026` | Truy cập toàn bộ Workspace học tập cá nhân, RAG Chat, Quiz, Flashcards, Pomodoro |
| **Sinh viên 2 (Student)** | `hoa.le@example.edu.vn` | `StudyMate@2026` | Tài khoản sinh viên mẫu với dữ liệu học phần Kinh tế & Phân tích dữ liệu |

---

## 4. Hướng dẫn Khởi chạy Hệ thống

### Bước 1: Khởi động Cơ sở dữ liệu MySQL
Đảm bảo MySQL / MariaDB đang chạy trên cổng `3306` (Ví dụ qua XAMPP Control Panel).
Cơ sở dữ liệu `studymate_db` đã được nạp schema đầy đủ từ `database/schema.sql` và seed dữ liệu từ `database/seed.sql`.

### Bước 2: Khởi chạy Python AI Microservice
Mở một cửa sổ PowerShell hoặc Terminal mới:
```powershell
L:\python311\python.exe -m uvicorn main:app --app-dir ai-service --host 127.0.0.1 --port 8000
```
- Endpoint kiểm tra sức khỏe dịch vụ: `http://127.0.0.1:8000/internal/v1/health`
- Swagger UI / Tài liệu API: `http://127.0.0.1:8000/docs`

### Bước 3: Khởi chạy PHP Backend & Web Workspace
Mở một cửa sổ PowerShell hoặc Terminal khác:
```powershell
php -S 127.0.0.1:8088 -t public
```

### Bước 4: Trải nghiệm Nền tảng
Mở trình duyệt Web truy cập:
```
http://127.0.0.1:8088/
```
1. **Trang chủ & AI Demo:** Thử nghiệm đặt câu hỏi trực tiếp mà không cần đăng nhập (giới hạn 5 lượt/ngày).
2. **Đăng nhập Sinh viên:** Bấm `Đăng nhập` -> Nhập `student@studymate.ai` / `StudyMate@2026`.
3. **Thư viện Tri thức:** Xem giáo trình có sẵn, tải lên PDF/TXT mới, bấm "Chia sẻ" để gửi duyệt.
4. **Trợ lý RAG AI:** Chọn cuộc hội thoại "Hỏi về cây AVL" hoặc tạo mới, đặt câu hỏi để nhận câu trả lời trích dẫn chính xác số trang giáo trình.
5. **Smart Quiz:** Làm bài thi trắc nghiệm đã có hoặc nhấn "Soạn Quiz mới bằng AI", nộp bài và xem chấm điểm tự động.
6. **Flashcards SM-2:** Chọn bộ thẻ, lật thẻ 3D và đánh giá mức độ nhớ theo thuật toán SuperMemo-2.
7. **Pomodoro & Ghi chú:** Khởi động đồng hồ 25 phút, tạo nhiệm vụ Kanban và viết ghi chú Markdown.
8. **Đăng nhập Admin:** Đăng xuất và đăng nhập bằng `admin@studymate.ai` / `StudyMate@2026` để mở tab Quản trị viên, duyệt tài liệu và quản lý sinh viên.

---

## 5. Kết quả Kiểm thử Tự động (Automated Verification)

Hệ thống đã trải qua bộ kiểm thử tự động toàn diện:
- `php tests/test_phase1.php`: **100% PASSED** (Env, Database PDO, Logger, Router, Response Envelope).
- `php tests/test_phase2_auth.php`: **100% PASSED** (Register, bCrypt verify, Bearer Token revocation, Role separation).
- `php tests/test_all_apis.php`: **100% PASSED** (10/10 module nghiệp vụ xác thực thành công).
- `L:\python311\python.exe tests/test_ai_service.py`: **100% PASSED** (Text extraction, Chunker, 768-dim Embeddings, ChromaDB Indexing, Semantic Search, Quiz JSON generator).
- **HTTP End-to-End Test:** Kiểm thử trực tiếp qua HTTP REST API trên cổng 8088 & 8000 thành công mỹ mãn.
