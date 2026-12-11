# 01. TỔNG QUAN DỰ ÁN (PROJECT OVERVIEW)
## Dự án: StudyMate AI
**Khẩu hiệu sản phẩm (Slogan):** *Your Personal Intelligent Learning Workspace*

---

## 1. Tầm nhìn & Sứ mệnh (Vision & Mission)

### 1.1. Tầm nhìn (Vision)
StudyMate AI hướng đến mục tiêu trở thành nền tảng không gian làm việc học tập thông minh (Intelligent Learning Workspace) hàng đầu dành cho sinh viên đại học và cao đẳng tại Việt Nam và khu vực. Nền tảng kết hợp sức mạnh của Mô hình Ngôn ngữ Lớn (LLMs), Hệ thống Tìm kiếm Tăng cường Tri thức (RAG - Retrieval-Augmented Generation) và các công cụ quản lý học tập cá nhân hóa nhằm biến việc tự học trở nên có phương pháp, hiệu quả và truyền cảm hứng.

### 1.2. Sứ mệnh (Mission)
- **Cá nhân hóa trải nghiệm học tập:** Biến kho tài liệu hàn lâm khô khan thành trợ lý AI đồng hành 24/7, có khả năng giải thích, tóm tắt và hướng dẫn học tập chuẩn xác theo từng chuyên ngành.
- **Tối ưu hóa năng suất:** Tích hợp liền mạch giữa việc đọc tài liệu, ghi chú thông minh, ôn tập ngắt quãng (Spaced Repetition Flashcards), kiểm tra định kỳ (Smart Quiz) và quản lý thời gian (Pomodoro, Calendar Sync).
- **Đảm bảo tính tin cậy học thuật:** Giải quyết triệt để vấn đề "ảo giác AI" (AI Hallucination) thông qua kiến trúc RAG với cơ chế trích dẫn nguồn (tên tài liệu, số trang, trích dẫn trực tiếp).

---

## 2. Đối tượng sử dụng (Target Audiences / Actors)

Hệ thống phân định 3 nhóm người dùng với vai trò và quyền hạn độc lập:

| Nhóm người dùng | Mô tả vai trò | Đặc quyền chính |
| :--- | :--- | :--- |
| **Guest (Khách vãng lai)** | Người dùng chưa đăng nhập hoặc chưa đăng ký tài khoản. | - Truy cập Landing Page, thông tin giới thiệu tính năng, bảng giá.<br>- Trải nghiệm AI Demo giới hạn (giới hạn số lượt/IP/ngày).<br>- Đăng ký tài khoản mới hoặc đăng nhập. |
| **Student (Sinh viên)** | Người học đã đăng ký tài khoản và đăng nhập thành công. | - Quản lý không gian học tập cá nhân (Workspace).<br>- Tải lên, phân loại và quản lý tài liệu cá nhân.<br>- Tương tác với AI Assistant (3 chế độ: Tổng quát, Theo tài liệu RAG, Gia sư bài tập).<br>- Tạo và làm Smart Quiz, ôn luyện Flashcard thông minh.<br>- Quản lý lịch học, nhiệm vụ, ghi chú, đồng bộ Google Calendar.<br>- Thiết lập mục tiêu, nhận lộ trình học tập và báo cáo phân tích định kỳ.<br>- Đề xuất chia sẻ tài liệu hữu ích lên Thư viện công khai. |
| **Admin (Quản trị viên)** | Ban quản trị và vận hành hệ thống. | - Quản lý danh mục hàn lâm (Ngành học, Môn học, Chương mục).<br>- Phê duyệt hoặc từ chối tài liệu đề xuất công khai.<br>- Giám sát hạn ngạch sử dụng AI (Token/Cost/Latency).<br>- Quản lý người dùng, nhật ký hệ thống (System & Audit Logs).<br>- Cấu hình tham số hệ thống.<br>*(Lưu ý: Không can thiệp trái phép vào dữ liệu ghi chú, hội thoại và tài liệu riêng tư của Sinh viên).* |

---

## 3. Bản đồ Module Chức năng (System Modules Overview)

Hệ thống được cấu trúc thành 10 module chức năng tích hợp chặt chẽ:

```
[ StudyMate AI System ]
  ├── M01: Public Website & AI Demo
  ├── M02: Authentication & Authorization (RBAC & OAuth2)
  ├── M03: Student Workspace (Personal Hub & Academic Profile)
  ├── M04: Knowledge Library & Document Processing Engine
  ├── M05: AI Learning Assistant (General, Doc-RAG, Exercise Tutor)
  ├── M06: Smart Quiz & Spaced Repetition Flashcards
  ├── M07: Study Productivity (Planner, Pomodoro, Notes)
  ├── M08: AI Personalization & Analytics (Roadmaps & Reports)
  ├── M09: Integration & Multi-channel Notification Engine
  └── M10: Admin Management & System Governance
```

---

## 4. Ràng buộc Công nghệ (Mandatory Tech Stack & Constraints)

Dự án tuân thủ nghiêm ngặt các quy định về công nghệ, không sử dụng các framework SPA phức tạp, tập trung vào hiệu năng, tính tường minh và kiến trúc chuẩn:

| Tầng kiến trúc | Công nghệ chỉ định | Mục đích & Ràng buộc kỹ thuật |
| :--- | :--- | :--- |
| **Frontend** | **HTML5, CSS3, Vanilla JavaScript** | - Tuyệt đối không dùng React, Vue, Angular, Next.js.<br>- Sử dụng cấu trúc Modular Vanilla JS (ES6 Classes/Modules).<br>- Giao diện Responsive hiện đại, tối ưu SEO và thời gian tải trang. |
| **Backend** | **Pure PHP (PHP 8.2+)** | - Kiến trúc MVC tường minh, viết sạch không phụ thuộc heavy framework (như Laravel/Symfony).<br>- Sử dụng **PDO** để truy vấn MySQL an toàn qua Prepared Statements.<br>- Xây dựng RESTful API chuẩn mực phục vụ Client và giao tiếp nội bộ. |
| **Database** | **MySQL 8.0+** & **ChromaDB** | - **MySQL:** Lưu trữ dữ liệu nghiệp vụ, quan hệ bảng chặt chẽ, index tối ưu, metadata của chunk vector.<br>- **ChromaDB:** Cơ sở dữ liệu vector mã nguồn mở lưu trữ embeddings phục vụ tìm kiếm ngữ nghĩa (Cosine Similarity). |
| **AI Microservice** | **Python (FastAPI)** | - Xử lý trích xuất văn bản (PDF, DOCX, PPTX, TXT, OCR hình ảnh).<br>- Thực hiện text chunking (Recursive Character Splitting), tính token.<br>- Gọi Embedding Models và đẩy vector vào ChromaDB.<br>- Điều phối prompt RAG và stream phản hồi về PHP Backend qua REST. |
| **AI Provider** | **Google Gemini API** *(Chính)* | - Sử dụng mô hình `gemini-1.5-flash` và `gemini-1.5-pro` (Text & Multimodal).<br>- Mô hình embedding `text-embedding-004`.<br>- Thiết kế lớp trừu tượng `AIProviderInterface` sẵn sàng thay thế/bổ sung OpenAI GPT-4o. |
| **Tích hợp bên ngoài** | Google Calendar API, Telegram Bot API, SMTP Email | - Đồng bộ lịch học hai chiều với Google Calendar.<br>- Gửi thông báo qua Telegram và Email giao dịch. |

---

## 5. Giá trị Cốt lõi & Khác biệt của StudyMate AI

1. **Kiến trúc RAG Học thuật Chuẩn xác:** Hệ thống không chỉ trả lời dựa trên tri thức chung mà trực tiếp trích xuất thông tin từ giáo trình, bài giảng của chính sinh viên, gắn kèm footnote chỉ rõ tên tài liệu và số trang cụ thể.
2. **Bảo mật & Cô lập Dữ liệu Cá nhân (Privacy by Design):** Tài liệu học tập, lịch sử hội thoại AI, ghi chú cá nhân của sinh viên được bảo vệ nghiêm ngặt. Admin chỉ quản lý tài liệu công khai đã qua phê duyệt.
3. **Vòng lặp Học tập Toàn diện (All-in-One Learning Loop):**
   $$\text{Tài liệu} \longrightarrow \text{Hỏi đáp AI} \longrightarrow \text{Tạo Quiz/Flashcard} \longrightarrow \text{Lập kế hoạch Pomodoro} \longrightarrow \text{Báo cáo tiến độ}$$
4. **Hiệu quả Chi phí & Khả năng Mở rộng:** Nhờ phân tầng rõ ràng giữa PHP Backend (xử lý nghiệp vụ nhanh, tốn ít tài nguyên) và Python FastAPI (chuyên sâu cho tác vụ nặng về AI/Embedding).

---

## 6. Phạm vi Dự án & Giới hạn (Scope & Out-of-Scope)

### Trong phạm vi (In-Scope):
- Phát triển đầy đủ 10 modules theo đúng đặc tả yêu cầu.
- Xử lý các định dạng tài liệu: PDF, DOCX, PPTX, TXT, JPG, JPEG, PNG.
- Quản lý phân cấp kiến thức: Ngành học (Major) $\rightarrow$ Môn học (Course) $\rightarrow$ Chương (Chapter) $\rightarrow$ Tài liệu (Document).
- Cơ chế kiểm duyệt tài liệu công khai 2 bước (Student gửi $\rightarrow$ Admin duyệt).
- Đồng bộ lịch 2 chiều với Google Calendar thông qua OAuth 2.0.

### Ngoài phạm vi (Out-of-Scope trong giai đoạn này):
- Tích hợp cổng thanh toán trực tuyến (mô hình Freemium/Subscription thanh toán thực tế sẽ tích hợp ở giai đoạn thương mại hóa).
- Ứng dụng di động Native (iOS/Android) – Phiên bản hiện tại tối ưu Web Responsive trên Mobile.
- Phòng học nhóm thời gian thực (Real-time collaborative whiteboard).
