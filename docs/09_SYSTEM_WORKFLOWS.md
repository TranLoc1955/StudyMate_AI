# 09. CÁC QUY TRÌNH HỆ THỐNG TRỌNG YẾU (SYSTEM WORKFLOWS)
## Dự án: StudyMate AI

Tài liệu này trực quan hóa chi tiết 9 quy trình nghiệp vụ và tích hợp cốt lõi của StudyMate AI bằng sơ đồ Activity Diagram và Sequence Diagram (Mermaid).

---

## 1. Quy trình 01: Đăng ký & Đăng nhập (Authentication Flow)

### 1.1. Activity Diagram (Đăng ký & Đăng nhập)
```mermaid
flowchart TD
    Start([Bắt đầu]) --> ChoiceMethod{Chọn phương thức}
    
    %% Nhánh Google OAuth
    ChoiceMethod -->|Google OAuth 2.0| GoogleAuth[Chuyển hướng đến Google Consent Screen]
    GoogleAuth --> GoogleCallback[Nhận Authorization Code từ Google]
    GoogleCallback --> ExchangeToken[Đổi mã lấy User Info & Email]
    ExchangeToken --> CheckUserExists{Tài khoản đã tồn tại?}
    CheckUserExists -->|Chưa có| CreateGoogleUser[Tạo User mới role=Student, status=active]
    CheckUserExists -->|Đã có| LinkGoogle[Liên kết Google ID nếu chưa có]
    CreateGoogleUser --> CreateSession[Tạo HttpOnly Session / JWT Token]
    LinkGoogle --> CreateSession

    %% Nhánh Local Auth
    ChoiceMethod -->|Tài khoản mật khẩu| ActionType{Thao tác}
    ActionType -->|Đăng ký| InputRegForm[Nhập Email, Tên, Mật khẩu]
    InputRegForm --> ValidateReg[Kiểm tra định dạng & trùng email]
    ValidateReg -->|Không hợp lệ| RegError[Báo lỗi trên form]
    RegError --> InputRegForm
    ValidateReg -->|Hợp lệ| HashPass[Mã hóa mật khẩu bcrypt cost 12]
    HashPass --> InsertUser[Lưu User & Profile, status=pending]
    InsertUser --> SendVerifyEmail[Gửi Email xác thực token]
    SendVerifyEmail --> UserClickLink[Sinh viên click liên kết trong Email]
    UserClickLink --> ActivateUser[Kích hoạt status=active]
    ActivateUser --> InputLoginForm

    ActionType -->|Đăng nhập| InputLoginForm[Nhập Email và Password]
    InputLoginForm --> CheckBruteForce{IP bị khóa Brute Force?}
    CheckBruteForce -->|Có| BlockLogin[Chặn 15 phút, báo lỗi]
    CheckBruteForce -->|Không| FindUser[Truy vấn User theo Email]
    FindUser --> VerifyPass{password_verify hợp lệ?}
    VerifyPass -->|Sai| IncFailedAttempts[Tăng biến đếm sai, ghi log]
    IncFailedAttempts --> InputLoginForm
    VerifyPass -->|Đúng| CheckStatus{Tài khoản active?}
    CheckStatus -->|Banned/Pending| NotifyStatus[Thông báo trạng thái tài khoản]
    CheckStatus -->|Active| CreateSession

    CreateSession --> RedirectRole{Vai trò người dùng}
    RedirectRole -->|Student| ToWorkspace[Chuyển hướng về Student Workspace]
    RedirectRole -->|Admin| ToAdminDash[Chuyển hướng về Admin Dashboard]
    ToWorkspace --> Done([Kết thúc])
    ToAdminDash --> Done
```

---

## 2. Quy trình 02: Tải lên & Phê duyệt Tài liệu (Document Upload & Moderation)

```mermaid
sequenceDiagram
    autonumber
    actor Student
    participant Web as Web Frontend
    participant PHP as PHP MVC Backend
    participant Storage as File Storage Disk
    participant DB as MySQL Database
    actor Admin

    Student->>Web: Chọn file tài liệu (PDF/DOCX/PPTX/TXT/Ảnh <= 25MB)
    Student->>Web: Nhập tiêu đề, chọn Môn/Chương, chọn "Đề xuất công khai"
    Web->>PHP: POST /api/v1/documents (multipart/form-data)
    
    PHP->>PHP: finfo_file: Xác thực MIME Type thực tế
    PHP->>PHP: Sinh tên file an toàn (UUIDv4.ext)
    PHP->>Storage: Ghi file vào storage/documents/{user_id}/
    
    alt Có đề xuất công khai
        PHP->>DB: INSERT INTO documents (visibility='public_pending', status='pending')
    else Giữ riêng tư cá nhân
        PHP->>DB: INSERT INTO documents (visibility='private', status='pending')
    end
    
    PHP-->>Web: 201 Created (document_id, message)
    Web-->>Student: Hiển thị trạng thái "Đang chuẩn bị xử lý AI"

    opt Nếu visibility = 'public_pending'
        Admin->>PHP: GET /api/v1/admin/documents/pending
        PHP->>DB: SELECT * FROM documents WHERE visibility='public_pending'
        DB-->>PHP: Danh sách tài liệu chờ duyệt
        PHP-->>Admin: Hiển thị tài liệu lên giao diện Moderation
        
        Admin->>Admin: Xem trước tài liệu, kiểm tra nội dung
        alt Duyệt tài liệu
            Admin->>PHP: POST /api/v1/admin/documents/{id}/approve
            PHP->>DB: UPDATE documents SET visibility='public_approved', reviewed_by=admin_id
            PHP->>DB: INSERT INTO notifications (user_id=student_id, title="Tài liệu đã được duyệt")
            PHP-->>Admin: 200 OK (Đã duyệt thành công)
        else Từ chối tài liệu
            Admin->>PHP: POST /api/v1/admin/documents/{id}/reject {reason}
            PHP->>DB: UPDATE documents SET visibility='public_rejected', rejection_reason=reason
            PHP->>DB: INSERT INTO notifications (user_id=student_id, title="Tài liệu bị từ chối")
            PHP-->>Admin: 200 OK (Đã từ chối)
        end
    end
```

---

## 3. Quy trình 03: Xử lý Tài liệu & Tạo Vector Embeddings (Async Processing Pipeline)

```mermaid
flowchart TD
    A[PHP Backend: Tạo job xử lý tài liệu] --> B[Gửi HTTP Webhook sang Python FastAPI /internal/v1/process-document]
    B --> C[FastAPI: Cập nhật status = 'parsing']
    C --> D{Kiểm tra định dạng file}
    
    D -->|PDF dạng văn bản| E1[Dùng pypdf / pdfplumber trích xuất text + page]
    D -->|PDF dạng ảnh / Scan| E2[Kích hoạt Tesseract OCR / Vision trích xuất text]
    D -->|Word .docx| E3[Dùng python-docx bóc tách đoạn và bảng]
    D -->|PowerPoint .pptx| E4[Dùng python-pptx trích xuất text từng slide]
    D -->|Plain Text .txt| E5[Đọc trực tiếp utf-8]
    
    E1 --> F[FastAPI: Cập nhật status = 'chunking']
    E2 --> F
    E3 --> F
    E4 --> F
    E5 --> F
    
    F --> G[Recursive Text Splitter: Cắt thành chunks 800 tokens, overlap 150]
    G --> H[FastAPI: Cập nhật status = 'embedding']
    H --> I[Gọi Gemini API: text-embedding-004 theo batch]
    I --> J[Nhận mảng vector 768 chiều từ Gemini]
    
    J --> K[ChromaDB: Lưu vector, chroma_id và metadata document_id, page]
    K --> L[FastAPI gửi Callback về PHP Backend: /internal/v1/document-callback]
    L --> M[PHP Backend: INSERT INTO document_chunks với chunk_text và chroma_id]
    M --> N[PHP Backend: UPDATE documents SET processing_status = 'completed']
    N --> O([Tài liệu đã sẵn sàng cho RAG Chat & Quiz])
```

---

## 4. Quy trình 04: Hỏi đáp AI bằng RAG (Document-based Learning Mode)

```mermaid
sequenceDiagram
    autonumber
    actor Student
    participant Web as Web Browser
    participant PHP as PHP MVC Backend
    participant Py as FastAPI AI Service
    participant Chroma as ChromaDB Vector Store
    participant Gemini as Gemini 1.5 API
    participant DB as MySQL Database

    Student->>Web: Nhập câu hỏi & chọn Document ID: 15
    Web->>PHP: POST /api/v1/chat/messages {conv_id, document_id, question}
    
    PHP->>DB: Kiểm tra quyền truy cập tài liệu 15 (owner = student HOẶC visibility = 'public_approved')
    alt Không có quyền truy cập
        PHP-->>Web: 403 Forbidden (Không có quyền dùng tài liệu này)
    else Hợp lệ
        PHP->>DB: INSERT INTO conversation_messages (sender='user', content=question)
        PHP->>Py: POST /internal/v1/rag-query {question, document_ids: [15], mode: 'document'}
        
        Py->>Gemini: Embedding câu hỏi (text-embedding-004)
        Gemini-->>Py: Vector câu hỏi (768 chiều)
        
        Py->>Chroma: Query vector Top-K=5 với WHERE document_id == 15
        Chroma-->>Py: Trả về Top 5 Chunks (chroma_id, distance, page_number)
        
        Py->>Py: Lọc các chunks có khoảng cách hợp lệ (Cosine Similarity >= 0.65)
        Py->>Py: Lắp ráp Prompt kỹ thuật số: System Instructions + Context (Footnotes) + Question
        
        Py->>Gemini: Call gemini-1.5-flash (GenerateContent)
        Gemini-->>Py: Trả về câu trả lời phân tích có trích dẫn nguồn
        
        Py-->>PHP: 200 OK {answer, citations: [{doc_id, page, chunk_id}], tokens_used}
        
        PHP->>DB: INSERT INTO conversation_messages (sender='assistant', content=answer, citations=json, is_doc=1)
        PHP->>DB: INSERT INTO ai_usage_logs (feature='chat_document', tokens=tokens_used)
        PHP-->>Web: 200 OK {message_id, answer, citations}
        Web-->>Student: Render câu trả lời Markdown kèm badge [Trang 12, Doc 15] có thể click
    end
```

---

## 5. Quy trình 05: Tạo và làm bài Smart Quiz (AI Quiz & Auto-grading)

```mermaid
flowchart TD
    A([Sinh viên chọn tạo Quiz]) --> B[Cấu hình: Chọn tài liệu/chủ đề, số câu 10, độ khó Medium, thời gian 15p]
    B --> C[Gửi POST /api/v1/quizzes/generate]
    C --> D[FastAPI: Trích xuất context tài liệu & gọi Gemini 1.5 với Structured JSON Schema]
    D --> E[Gemini sinh mảng 10 câu hỏi trắc nghiệm gồm 4 options, đáp án đúng, giải thích, topic_tag]
    E --> F[PHP Backend: Lưu vào quizzes và quiz_questions]
    F --> G[Web: Mở giao diện phòng thi với đồng hồ đếm ngược 15:00]
    
    G --> H[Sinh viên tích chọn đáp án cho từng câu]
    H --> I{Hành động nộp bài}
    I -->|Chủ động bấm Nộp bài| J[Gửi toàn bộ selected_options lên Backend]
    I -->|Hết giờ đếm ngược| J
    
    J --> K[Backend so khớp selected_option với correct_option]
    K --> L[Tính điểm số: Score = (Số câu đúng / 10) * 100]
    L --> M[Lưu kết quả vào quiz_attempts và chi tiết quiz_attempt_answers]
    M --> N[Phân tích Topic Tags: Xác định Strong Topics và Weak Topics]
    N --> O[Web: Hiển thị kết quả điểm số, đáp án đúng/sai kèm lời giải thích chi tiết từng câu]
    O --> P([Kết thúc])
```

---

## 6. Quy trình 06: Tạo & Điều chỉnh Lộ trình Học tập (AI Study Roadmap)

```mermaid
sequenceDiagram
    autonumber
    actor Student
    participant Web as Web Frontend
    participant PHP as PHP MVC Backend
    participant Py as FastAPI AI Service
    participant Gemini as Gemini 1.5 API
    participant DB as MySQL Database

    Student->>Web: Nhập mục tiêu: "Đạt điểm A môn Giải tích trong 6 tuần, học 60p/ngày"
    Web->>PHP: POST /api/v1/roadmaps/generate {target, subject, duration_weeks}
    PHP->>DB: INSERT INTO learning_goals (title, target_date, status='active')
    PHP->>Py: POST /internal/v1/generate-roadmap {goal_id, subject, target, duration}
    
    Py->>Gemini: Lập kế hoạch sư phạm chia nhỏ theo 6 Milestones tuần
    Gemini-->>Py: JSON cấu trúc: 6 Milestones (Chủ đề, công việc, deadline dự kiến)
    
    Py-->>PHP: Trả về danh sách Milestones
    PHP->>DB: INSERT INTO learning_roadmaps & roadmap_milestones
    PHP-->>Web: Trả về toàn bộ cây lộ trình
    Web-->>Student: Hiển thị Roadmap trực quan

    Note over Student, DB: Quá trình học tập & theo dõi thích ứng (Adaptive Learning)
    Student->>Web: Hoàn thành bài quiz tuần 2 nhưng điểm dưới 50%
    Web->>PHP: Ghi nhận quiz score thấp
    PHP->>Py: Kiểm tra độ lệch tiến độ học tập
    Py->>Gemini: Đề xuất điều chỉnh lộ trình cho điểm yếu phát sinh
    Gemini-->>Py: "Bổ sung 2 ngày ôn tập phần Đạo hàm riêng và thêm 1 bài quiz củng cố"
    Py-->>PHP: Cập nhật ai_adjustment_notes
    PHP->>DB: UPDATE learning_roadmaps SET ai_adjustment_notes = notes
    PHP->>Web: Hiển thị thông báo khuyến nghị điều chỉnh lộ trình
```

---

## 7. Quy trình 07: Đồng bộ Lịch học Hai chiều với Google Calendar (2-Way Sync)

```mermaid
sequenceDiagram
    autonumber
    actor Student
    participant Web as Web Browser
    participant PHP as PHP MVC Backend
    participant DB as MySQL Database
    participant Google as Google Calendar API
    participant Cron as Background Cron Job (Mỗi 15p)

    Note over Student, Google: 1. Xác thực OAuth 2.0
    Student->>Web: Bấm "Kết nối Google Calendar"
    Web->>PHP: GET /api/v1/integrations/google/auth
    PHP-->>Web: Redirect đến Google OAuth URL (scope: calendar.events)
    Web->>Google: Đăng nhập & chấp thuận cấp quyền
    Google-->>PHP: Callback với Authorization Code
    PHP->>Google: Trao đổi Code lấy Access Token & Refresh Token
    Google-->>PHP: Trả về Token Pair
    PHP->>PHP: Mã hóa Token bằng AES-256-CBC
    PHP->>DB: INSERT/UPDATE google_calendar_connections
    PHP-->>Web: Báo kết nối thành công

    Note over Student, Google: 2. Chiều Đẩy: StudyMate -> Google Calendar
    Student->>Web: Tạo nhiệm vụ mới "Nộp bài tập lớn Web", Due: 20/11 23:59
    Web->>PHP: POST /api/v1/tasks
    PHP->>DB: INSERT INTO study_tasks
    PHP->>Google: POST /calendars/primary/events (Dùng decrypted access token)
    Google-->>PHP: 201 Created (Google Event ID: "g_evt_998877")
    PHP->>DB: UPDATE study_tasks SET google_calendar_event_id="g_evt_998877", sync_status='synced'

    Note over Cron, Google: 3. Chiều Kéo: Google Calendar -> StudyMate
    Cron->>PHP: Chạy script sync-calendar.php
    PHP->>DB: Lấy danh sách kết nối active kèm sync_token
    PHP->>Google: GET /calendars/primary/events?syncToken=xxx
    Google-->>PHP: Danh sách sự kiện thay đổi (Updated / Deleted)
    loop Xử lý từng sự kiện thay đổi
        PHP->>DB: UPDATE study_tasks SET due_date = new_time WHERE google_calendar_event_id = event.id
    end
    PHP->>DB: Cập nhật nextSyncToken và last_synced_at
```

---

## 8. Quy trình 08: Gửi Thông báo Đa kênh (Notification Dispatcher)

```mermaid
flowchart TD
    Trigger([Sự kiện: Deadline sắp đến / Duyệt tài liệu / Báo cáo tuần]) --> Dispatcher[Notification Dispatcher]
    Dispatcher --> FetchPref[Truy vấn bảng notification_preferences theo user_id]
    
    %% Kênh In-App Web (Luôn bật)
    FetchPref --> InApp[Tạo bản ghi vào bảng notifications]
    InApp --> WebUI[Hiển thị Chuông đỏ trên Header Website khi user online]
    
    %% Kênh Email
    FetchPref --> CheckEmail{email_enabled == 1?}
    CheckEmail -->|Có| BuildEmail[Render Template HTML Email cá nhân hóa]
    BuildEmail --> SendSMTP[Gửi qua máy chủ SMTP TLS cổng 587]
    SendSMTP --> EmailSuccess[Người dùng nhận Email trong Inbox]
    CheckEmail -->|Không| SkipEmail[Bỏ qua]
    
    %% Kênh Telegram
    FetchPref --> CheckTele{telegram_enabled == 1 & is_verified == 1?}
    CheckTele -->|Có| FormatBotMsg[Định dạng tin nhắn Markdown cho Telegram]
    FormatBotMsg --> SendTeleAPI[Gọi HTTPS POST https://api.telegram.org/botTOKEN/sendMessage]
    SendTeleAPI --> TeleSuccess[Điện thoại/PC nhận tin nhắn bot tức thì]
    CheckTele -->|Không| SkipTele[Bỏ qua]
```

---

## 9. Quy trình 09: Quản trị Hệ thống & Kiểm toán (Admin System Governance)

```mermaid
flowchart TD
    Admin([Quản trị viên đăng nhập]) --> Dash[Admin Dashboard Tổng quan]
    Dash --> ActionSelect{Chọn nghiệp vụ quản trị}
    
    %% Quản lý danh mục
    ActionSelect -->|Danh mục học thuật| CatManage[Thêm / Sửa Ngành học, Môn học, Chương mục]
    CatManage --> LogCat[Ghi system_logs: CAT_UPDATE]
    
    %% Kiểm duyệt tài liệu
    ActionSelect -->|Duyệt tài liệu| ReviewDoc[Xem tài liệu status=public_pending]
    ReviewDoc --> ApproveReject{Quyết định}
    ApproveReject -->|Phê duyệt| SetApproved[UPDATE visibility='public_approved']
    ApproveReject -->|Từ chối| SetRejected[UPDATE visibility='public_rejected' kèm lý do]
    SetApproved --> NotifAuthor[Bắn thông báo cho sinh viên]
    SetRejected --> NotifAuthor
    NotifAuthor --> LogDoc[Ghi system_logs: DOC_MODERATE]
    
    %% Quản lý người dùng
    ActionSelect -->|Quản lý người dùng| UserManage[Xem danh sách, Khóa/Mở khóa tài khoản]
    UserManage --> LogUser[Ghi system_logs: USER_STATUS_CHANGE]
    
    %% Giám sát AI
    ActionSelect -->|Giám sát AI Token| AIMonitor[Xem biểu đồ tiêu thụ Tokens, Chi phí, Độ trễ]
    AIMonitor --> FilterFeature[Lọc theo tính năng: Chat, Quiz, Summarize]
    
    %% Cấu hình tham số
    ActionSelect -->|Cấu hình hệ thống| SysConfig[Cập nhật system_settings: Max Upload, Demo Limit]
    SysConfig --> LogConfig[Ghi system_logs: CONFIG_UPDATE]
```
