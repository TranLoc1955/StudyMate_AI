# 03. ĐẶC TẢ USE CASE CHI TIẾT (USE CASE SPECIFICATION)
## Dự án: StudyMate AI

---

## 1. Sơ đồ Use Case Tổng quan (System Use Case Diagrams)

```mermaid
flowchart LR
    subgraph Actors
        Guest["Khách vãng lai (Guest)"]
        Student["Sinh viên (Student)"]
        Admin["Quản trị viên (Admin)"]
    end

    subgraph M01_M02["M01 & M02: Công khai & Định danh"]
        UC01["Xem Landing Page & Thử AI Demo"]
        UC02["Đăng ký tài khoản (Local/Google)"]
        UC03["Đăng nhập & Quản lý phiên"]
        UC04["Khôi phục mật khẩu"]
    end

    subgraph M03_M04["M03 & M04: Không gian & Thư viện"]
        UC05["Xem Workspace Dashboard"]
        UC06["Quản lý Hồ sơ học tập"]
        UC07["Tải lên tài liệu cá nhân"]
        UC08["Đề xuất chia sẻ tài liệu công khai"]
        UC09["Duyệt / Từ chối tài liệu"]
    end

    subgraph M05_M06["M05 & M06: Trợ lý AI & Đánh giá"]
        UC10["Hỏi đáp AI theo 3 chế độ (RAG)"]
        UC11["Tóm tắt tài liệu & Trích dẫn"]
        UC12["Tạo & Làm Smart Quiz"]
        UC13["Học Flashcard lặp lại ngắt quãng"]
    end

    subgraph M07_M08["M07 & M08: Năng suất & Lộ trình"]
        UC14["Lập kế hoạch & Chạy Pomodoro"]
        UC15["Viết ghi chú học tập (Markdown)"]
        UC16["Tạo mục tiêu & Lộ trình AI"]
        UC17["Xem báo cáo phân tích học tập"]
    end

    subgraph M09_M10["M09 & M10: Tích hợp & Quản trị"]
        UC18["Đồng bộ Google Calendar 2 chiều"]
        UC19["Cấu hình & Nhận thông báo đa kênh"]
        UC20["Quản lý Danh mục & Người dùng"]
        UC21["Giám sát AI Tokens & Logs hệ thống"]
    end

    Guest --> UC01
    Guest --> UC02
    Guest --> UC03
    Guest --> UC04

    Student --> UC03
    Student --> UC05
    Student --> UC06
    Student --> UC07
    Student --> UC08
    Student --> UC10
    Student --> UC11
    Student --> UC12
    Student --> UC13
    Student --> UC14
    Student --> UC15
    Student --> UC16
    Student --> UC17
    Student --> UC18
    Student --> UC19

    Admin --> UC03
    Admin --> UC09
    Admin --> UC20
    Admin --> UC21
```

---

## 2. Đặc tả 9 Use Case Nghiệp vụ Trọng yếu

---

### UC-01: Đăng ký & Đăng nhập hệ thống (Authentication Flow)
- **Tác nhân chính:** Guest, Student, Admin.
- **Mục đích:** Cấp quyền truy cập hợp lệ vào không gian làm việc hoặc trang quản trị.
- **Tiền điều kiện:** Người dùng có thiết bị truy cập trình duyệt internet; có tài khoản email hoặc tài khoản Google.
- **Hậu điều kiện:** Người dùng nhận được phiên làm việc hợp lệ (JWT/Session cookie) và được điều hướng về đúng Dashboard tương ứng với vai trò.

#### Luồng xử lý chính (Main Flow - Local Login):
1. Người dùng chọn "Đăng nhập" trên thanh điều hướng.
2. Hệ thống hiển thị form đăng nhập (Email và Mật khẩu).
3. Người dùng nhập email và mật khẩu, nhấn nút "Đăng nhập".
4. Hệ thống kiểm tra định dạng dữ liệu (Email hợp lệ, mật khẩu không được rỗng).
5. Hệ thống truy vấn CSDL tìm kiếm tài khoản theo email.
6. Hệ thống kiểm tra trạng thái tài khoản (`status = 'active'`).
7. Hệ thống xác thực mật khẩu bằng hàm `password_verify` với chuỗi băm trong CSDL.
8. Hệ thống khởi tạo phiên làm việc, thiết lập cookie bảo mật `HttpOnly`, `SameSite=Strict`.
9. Hệ thống ghi nhật ký đăng nhập thành công vào bảng `system_logs`.
10. Hệ thống chuyển hướng người dùng đến Workspace (Student) hoặc Admin Dashboard (Admin).

#### Luồng xử lý thay thế 1 (Google OAuth 2.0):
1. Người dùng chọn "Đăng nhập bằng Google".
2. Hệ thống chuyển hướng người dùng đến trang xác thực Google OAuth Consent Screen.
3. Người dùng đồng ý cấp quyền truy cập email và profile cơ bản.
4. Google chuyển hướng về Callback URL của hệ thống kèm mã ủy quyền (Authorization Code).
5. Hệ thống trao đổi Authorization Code lấy Google ID Token và Access Token.
6. Hệ thống giải mã token để lấy thông tin Email, Họ tên, Google Sub ID.
7. Nếu Email đã tồn tại: Hệ thống liên kết Google ID (nếu chưa có) và đăng nhập.
8. Nếu Email chưa tồn tại: Hệ thống tự động tạo người dùng mới với vai trò `Student`, trạng thái `active`.
9. Khởi tạo phiên làm việc và chuyển hướng đến Student Workspace.

#### Luồng xử lý thay thế 2 (Đăng ký tài khoản mới):
1. Người dùng chọn "Đăng ký tài khoản".
2. Người dùng nhập: Họ và tên, Email, Mật khẩu, Xác nhận mật khẩu, đồng ý điều khoản dịch vụ.
3. Hệ thống kiểm tra email chưa từng đăng ký trong CSDL; mật khẩu tối thiểu 8 ký tự, có chữ hoa, số và ký tự đặc biệt.
4. Hệ thống mã hóa mật khẩu bằng `bcrypt` (cost 12), lưu bản ghi vào `users` và bảng `user_profiles`.
5. Hệ thống gửi email kích hoạt tài khoản kèm token bảo mật (hết hạn trong 24 giờ).
6. Người dùng nhấn liên kết trong email, hệ thống cập nhật `email_verified_at` và kích hoạt tài khoản.

#### Luồng ngoại lệ (Exceptions):
- *E1 - Sai mật khẩu hoặc email không tồn tại:* Hệ thống hiển thị thông báo lỗi chung "Email hoặc mật khẩu không chính xác" (tránh dò tài khoản) và tăng biến đếm số lần đăng nhập thất bại.
- *E2 - Tài khoản bị khóa (Banned/Inactive):* Hệ thống chặn đăng nhập và thông báo: "Tài khoản của bạn đã bị vô hiệu hóa. Vui lòng liên hệ quản trị viên."
- *E3 - Vượt quá số lần đăng nhập sai (Brute Force):* Nếu sai quá 5 lần liên tiếp trong 15 phút từ cùng một IP, khóa tạm thời IP đó trong 15 phút.

---

### UC-02: Tải lên & Đề xuất tài liệu công khai (Document Upload & Propose)
- **Tác nhân chính:** Student, Admin.
- **Mục đích:** Đưa tài liệu học tập vào hệ thống để đọc, phân loại và sẵn sàng phục vụ xử lý AI.
- **Tiền điều kiện:** Student đã đăng nhập tài khoản hợp lệ.
- **Hậu điều kiện:** File tài liệu được lưu trữ an toàn trên máy chủ, metadata được ghi vào MySQL với trạng thái `processing_status = 'pending'`, và một tác vụ trích xuất được kích hoạt.

#### Luồng xử lý chính:
1. Sinh viên vào Thư viện tài liệu cá nhân, nhấn "Tải lên tài liệu".
2. Hệ thống hiển thị giao diện tải file (hỗ trợ kéo thả).
3. Sinh viên chọn file (PDF, DOCX, PPTX, TXT, PNG, JPG $\le 25\text{MB}$), nhập tên hiển thị, mô tả, chọn Ngành học $\rightarrow$ Môn học $\rightarrow$ Chương mục liên quan.
4. Sinh viên có thể tích chọn checkbox: *"Đề xuất chia sẻ lên Thư viện công khai"*.
5. Sinh viên nhấn "Xác nhận tải lên".
6. Hệ thống phía Client kiểm tra sơ bộ định dạng và kích thước file.
7. File được gửi qua multipart/form-data đến PHP Backend.
8. PHP Backend kiểm tra MIME type thực tế (thông qua `finfo`), quét mã độc và sinh tên file duy nhất (UUID v4 + extension).
9. File được lưu vào thư mục lưu trữ an toàn `storage/documents/{user_id}/`.
10. PHP lưu bản ghi vào bảng `documents` với `visibility = 'private'` (nếu không đề xuất) hoặc `visibility = 'public_pending'` (nếu có đề xuất chia sẻ), `processing_status = 'pending'`.
11. PHP tạo bản ghi công việc vào bảng `document_processing_jobs` và gửi yêu cầu bất đồng bộ (Webhook/HTTP call) sang Python FastAPI Service để bắt đầu quá trình xử lý vector hóa.
12. Hệ thống trả về thông báo tải lên thành công kèm Document ID và tiến trình xử lý.

#### Luồng xử lý thay thế:
- Sinh viên có thể đề xuất một tài liệu cá nhân đã tải lên trước đó lên Thư viện công khai bất kỳ lúc nào bằng cách nhấn nút "Chia sẻ công khai" trong menu hành động của tài liệu.

#### Luồng ngoại lệ:
- *E1 - File vượt quá dung lượng ( > 25MB):* Hệ thống từ chối nhận file và báo lỗi: "Kích thước tệp vượt quá giới hạn 25MB".
- *E2 - Sai định dạng file hợp lệ:* Hệ thống báo lỗi và hướng dẫn các định dạng được hỗ trợ.
- *E3 - Ổ đĩa máy chủ hết dung lượng:* Hệ thống ghi log khẩn cấp và báo lỗi dịch vụ cho người dùng.

---

### UC-03: Xử lý tài liệu & Tạo Embeddings (Document Processing & Vectorization)
- **Tác nhân:** Python FastAPI Service, ChromaDB, Gemini Embedding API.
- **Mục đích:** Chuyển đổi văn bản phi cấu trúc thành các đoạn văn bản (chunks) và biểu diễn vector toán học để phục vụ tìm kiếm ngữ nghĩa.
- **Tiền điều kiện:** Bản ghi tài liệu đã được lưu trong MySQL với `processing_status = 'pending'`.
- **Hậu điều kiện:** Dữ liệu chunks được lưu trong MySQL (`document_chunks`), vectors được lưu trong ChromaDB, trạng thái tài liệu chuyển sang `completed`.

#### Luồng xử lý chính:
```mermaid
sequenceDiagram
    autonumber
    actor Student
    participant PHP as PHP MVC Backend
    participant DB as MySQL Database
    participant Py as FastAPI AI Service
    participant Gemini as Gemini Embedding API
    participant Chroma as ChromaDB Vector Store

    Student->>PHP: Upload tài liệu
    PHP->>DB: INSERT INTO documents (status='pending')
    PHP->>Py: POST /internal/v1/documents/process {doc_id, file_path}
    PHP-->>Student: 202 Accepted (Đang xử lý ngầm)
    
    activate Py
    Py->>Py: Extract Text (pypdf/python-docx/python-pptx/pytesseract)
    Py->>Py: Text Chunking (Recursive Splitter: size 800, overlap 150)
    Py->>Gemini: Batch Embeddings (text-embedding-004)
    Gemini-->>Py: Trả về danh sách Vector (dim=768)
    
    Py->>Chroma: Thêm embeddings & metadata (doc_id, chunk_id, page)
    Chroma-->>Py: Lưu thành công
    
    Py->>PHP: POST /internal/v1/documents/callback {status='completed', chunks_meta}
    deactivate Py
    
    PHP->>DB: INSERT INTO document_chunks & UPDATE documents (status='completed')
    PHP->>Student: WebSocket / Polling: Cập nhật tài liệu đã sẵn sàng AI
```

#### Luồng ngoại lệ:
- *E1 - Tài liệu là file PDF scan không có text layer:* Hệ thống tự động chuyển sang cơ chế OCR (Tesseract / Gemini Vision) để nhận dạng chữ.
- *E2 - Lỗi kết nối Gemini API (Quá hạn ngạch/Timeout):* Hệ thống thực hiện Retry tối đa 3 lần với khoảng cách thời gian tăng dần (Exponential Backoff: 2s, 4s, 8s). Nếu vẫn thất bại, cập nhật `processing_status = 'failed'` và ghi nguyên nhân lỗi vào `processing_error`.

---

### UC-04: Hỏi đáp AI bằng RAG (AI Learning Assistant with RAG)
- **Tác nhân:** Student, Python FastAPI Service, Gemini 1.5 Flash/Pro, ChromaDB.
- **Mục đích:** Trả lời câu hỏi học tập chuẩn xác dựa trên tài liệu đã chọn hoặc kiến thức chung, trích dẫn nguồn cụ thể.
- **Tiền điều kiện:** Student đã đăng nhập; nếu chọn chế độ Document-based thì tài liệu đã qua xử lý (`completed`).

#### Luồng xử lý chính (Chế độ Document-based Learning Mode):
1. Sinh viên mở giao diện AI Chat, chọn chế độ "Document-based Learning".
2. Sinh viên chọn 1 hoặc nhiều tài liệu từ danh sách tài liệu cá nhân hoặc tài liệu công khai đã duyệt.
3. Sinh viên nhập câu hỏi: *"Khái niệm Đa hình trong hướng đối tượng được giải thích như thế nào trong chương này?"*.
4. Frontend gửi yêu cầu đến PHP Backend (`POST /api/v1/chat/messages`).
5. PHP Backend kiểm tra quyền truy cập của sinh viên đối với các tài liệu đã chọn (chỉ được chọn tài liệu do chính mình tạo HOẶC tài liệu công khai có `visibility = 'public_approved'`).
6. PHP Backend lưu tin nhắn người dùng vào bảng `conversation_messages` với `sender_type = 'user'`.
7. PHP Backend chuyển tiếp yêu cầu sang Python FastAPI Service kèm `question`, `user_id`, `document_ids`.
8. Python Service thực hiện embedding câu hỏi qua Gemini `text-embedding-004`.
9. Python Service truy vấn ChromaDB với vector câu hỏi, lọc theo `where`:
   $$\text{document\_id} \in [\text{selected\_document\_ids}]$$
10. ChromaDB trả về Top-K đoạn văn bản phù hợp nhất ($K = 5$, độ tương đồng Cosine $\ge 0.65$).
11. Python Service lắp ráp Prompt kỹ thuật số theo cấu trúc:
    - *System Instruction:* Hướng dẫn vai trò trợ lý học tập, yêu cầu trả lời trung thực, căn cứ vào Context được cấp, trích dẫn nguồn số trang.
    - *Retrieved Context:* Đoạn văn bản 1 (Trang 15), Đoạn văn bản 2 (Trang 18)...
    - *User Question:* Câu hỏi của sinh viên.
12. Python Service gọi Gemini 1.5 Flash sinh câu trả lời.
13. Gemini trả về nội dung hoàn chỉnh và danh sách trích dẫn (Footnotes).
14. Python Service trả kết quả về PHP Backend; PHP ghi nhận tin nhắn AI vào bảng `conversation_messages` với `sender_type = 'assistant'`, đính kèm `citations` dạng JSON, và ghi log token vào `ai_usage_logs`.
15. Giao diện hiển thị tin nhắn kèm các badge trích dẫn (ví dụ: `[Tài liệu OOP, Trang 15]`). Sinh viên có thể click vào badge để mở ngay trang tương ứng trên trình đọc tài liệu.

#### Luồng xử lý thay thế 1 (General Learning Mode):
- Bỏ qua bước tìm kiếm trong ChromaDB; gửi câu hỏi trực tiếp cùng ngữ cảnh hội thoại gần nhất đến Gemini với System Prompt định hướng sư phạm. Đánh dấu cờ `is_document_based = 0`.

#### Luồng xử lý thay thế 2 (Exercise Tutor Mode):
- System Prompt yêu cầu AI đóng vai trò gia sư gợi mở tư duy: Phân tích yêu cầu bài toán, gợi ý định lý/công thức áp dụng, yêu cầu học sinh làm từng bước thay vì đưa ra lời giải hoàn chỉnh ngay lập tức.

---

### UC-05: Tạo và làm bài Smart Quiz (AI Quiz & Auto-grading)
- **Tác nhân:** Student, FastAPI Service, Gemini 1.5.
- **Mục đích:** Tự động tạo bài kiểm tra trắc nghiệm từ tài liệu hoặc chủ đề để củng cố kiến thức và chấm điểm tức thì.
- **Tiền điều kiện:** Sinh viên đã đăng nhập; có tài liệu đã hoàn thành embedding hoặc nhập tên chủ đề cụ thể.

#### Luồng xử lý chính:
1. Sinh viên truy cập module Smart Quiz, chọn "Tạo đề thi mới".
2. Sinh viên cấu hình:
   - Nguồn nội dung: Chọn từ tài liệu cá nhân/công khai HOẶC nhập tên chủ đề học thuật.
   - Số lượng câu hỏi: 5, 10, 15, hoặc 20 câu.
   - Độ khó: Dễ (Nhận biết), Trung bình (Thông hiểu), Khó (Vận dụng/Tư duy), Hỗn hợp.
   - Thời gian làm bài: Ví dụ 15 phút (hoặc không giới hạn thời gian).
3. Sinh viên nhấn "Khởi tạo bài Quiz bằng AI".
4. PHP Backend gửi yêu cầu sang Python AI Service.
5. AI Service trích xuất nội dung trọng tâm từ tài liệu / chủ đề, gửi prompt sinh cấu trúc JSON nghiêm ngặt (sử dụng Gemini JSON Mode / Structured Output):
   - Danh sách câu hỏi, 4 phương án A/B/C/D, đáp án đúng, lời giải thích chi tiết, thẻ chủ đề (topic tag).
6. Hệ thống lưu đề thi vào bảng `quizzes` và các câu hỏi vào bảng `quiz_questions`.
7. Giao diện hiển thị trang làm bài với đồng hồ đếm ngược.
8. Sinh viên chọn đáp án cho từng câu hỏi.
9. Sinh viên nhấn "Nộp bài" (hoặc hệ thống tự nộp khi đồng hồ về 00:00).
10. PHP Backend tính điểm:
    $$\text{Điểm số} = \left(\frac{\text{Số câu đúng}}{\text{Tổng số câu}}\right) \times 100$$
11. Hệ thống lưu kết quả vào bảng `quiz_attempts` và chi tiết từng câu trả lời vào `quiz_attempt_answers`.
12. Hiển thị trang kết quả: Điểm số, thời gian làm, lời giải thích từng câu, danh sách chủ đề làm tốt và chủ đề cần củng cố lại.

---

### UC-06: Tạo & Theo dõi lộ trình học tập (AI Study Roadmap)
- **Tác nhân:** Student, AI Service.
- **Mục đích:** Lập kế hoạch học tập dài hạn dựa trên mục tiêu cụ thể của sinh viên và tự động tinh chỉnh lộ trình theo tiến độ thực tế.
- **Tiền điều kiện:** Sinh viên đã thiết lập hồ sơ ngành học và mục tiêu học tập.

#### Luồng xử lý chính:
1. Sinh viên vào mục "Lộ trình học tập" (Study Roadmap), chọn "Tạo mục tiêu mới".
2. Sinh viên nhập thông tin mục tiêu:
   - Tên môn học / Kỹ năng muốn đạt được (Ví dụ: "Ôn thi Giữa kỳ môn Hệ cơ sở dữ liệu").
   - Trình độ hiện tại (Bắt đầu, Trung bình).
   - Điểm số mong muốn / Mục tiêu đầu ra (Ví dụ: "Đạt điểm 8.5+").
   - Hạn chót (Target Date): Ví dụ 4 tuần nữa.
   - Thời gian có thể dành mỗi ngày: 90 phút.
3. Sinh viên nhấn "Xây dựng lộ trình với AI".
4. Hệ thống phân tích đề cương môn học (nếu có trong hệ thống) và gọi Gemini sinh lộ trình theo từng cột mốc (Milestones).
5. Hệ thống lưu vào bảng `learning_goals`, `learning_roadmaps`, và `roadmap_milestones`.
6. Mỗi cột mốc bao gồm: Tên chủ đề, tài liệu gợi ý đọc, số bài tập cần làm, thời gian hoàn thành dự kiến.
7. Khi sinh viên học tập, hoàn thành bài quiz hoặc nhiệm vụ, hệ thống cập nhật tỷ lệ hoàn thành (`progress_percent`).
8. Nếu sinh viên trễ hạn hoặc làm bài quiz chủ đề nào đó dưới 50% điểm, AI đưa ra khuyến nghị điều chỉnh: "Bạn đang gặp khó khăn ở phần Chuẩn hóa CSDL (BCNF). AI đề xuất dãn tiến độ thêm 2 ngày và bổ sung 1 bài quiz củng cố."

---

### UC-07: Đồng bộ lịch học hai chiều với Google Calendar (2-Way Calendar Sync)
- **Tác nhân:** Student, Google Calendar API, Background Sync Cron.
- **Mục đích:** Giúp sinh viên quản lý thời gian học tập tập trung mà không bỏ lỡ lịch thi, deadline bài tập trên điện thoại cá nhân.
- **Tiền điều kiện:** Sinh viên có tài khoản Google và cho phép cấp quyền truy cập lịch.

#### Luồng xử lý chính:
1. Sinh viên vào Cài đặt $\rightarrow$ Liên kết dịch vụ $\rightarrow$ Chọn "Kết nối Google Calendar".
2. Hệ thống chuyển hướng xác thực OAuth2 với các scope `https://www.googleapis.com/auth/calendar.events`.
3. Sinh viên chấp thuận ủy quyền.
4. Google chuyển về callback, hệ thống lấy `access_token` và `refresh_token`, mã hóa bằng AES-256 và lưu vào bảng `google_calendar_connections`.
5. **Chiều 1 (StudyMate $\rightarrow$ Google Calendar):**
   - Khi sinh viên tạo nhiệm vụ mới (`study_tasks`) có ngày hết hạn và giờ cụ thể.
   - Hệ thống gọi Google Calendar API tạo một Event tương ứng trên Google Calendar của sinh viên.
   - Nhận về `event_id` từ Google và lưu vào `study_tasks.google_calendar_event_id`, đánh dấu `sync_status = 'synced'`.
6. **Chiều 2 (Google Calendar $\rightarrow$ StudyMate):**
   - Định kỳ (mỗi 15 phút qua cron job) hoặc khi nhận Webhook thông báo từ Google.
   - Hệ thống truy vấn các sự kiện đã thay đổi (dựa vào `sync_token`).
   - Nếu sự kiện trên Google Calendar bị đổi giờ hoặc xóa, hệ thống tự động cập nhật thời gian nhiệm vụ tương ứng trong `study_tasks`.

---

### UC-08: Quản lý & Điều phối thông báo đa kênh (Notification Engine)
- **Tác nhân:** System, Student, SMTP Server, Telegram Bot.
- **Mục đích:** Nhắc nhở đúng lúc, đúng kênh người dùng mong muốn về các sự kiện học tập quan trọng.

#### Luồng xử lý chính:
1. Hệ sinh thái sự kiện (Event Triggers):
   - Nhiệm vụ đến hạn trước 24 giờ hoặc trước 2 giờ.
   - Tài liệu đề xuất được Admin phê duyệt hoặc từ chối.
   - Báo cáo tổng kết tuần được hoàn thành.
2. Bộ định tuyến thông báo (Notification Dispatcher) kiểm tra bảng `notification_preferences` của người dùng:
   - *Kênh In-app (Web):* Luôn tạo một bản ghi vào bảng `notifications` với `is_read = 0`. Hiển thị icon chuông đỏ trên giao diện khi người dùng online.
   - *Kênh Email (nếu bật):* Đưa tác vụ vào hàng đợi gửi email SMTP; định dạng template HTML trang nhã.
   - *Kênh Telegram (nếu bật & đã liên kết):* Gửi tin nhắn qua Telegram Bot API đến `telegram_chat_id` của sinh viên.
3. Người dùng đọc thông báo trên Web, hệ thống cập nhật `is_read = 1` và `read_at = NOW()`.

---

### UC-09: Quản trị & Phê duyệt hệ thống (Admin Governance)
- **Tác nhân:** Admin.
- **Mục đích:** Quản lý tài nguyên dùng chung, kiểm duyệt nội dung, bảo đảm tính an toàn và giám sát chi phí vận hành hệ thống.

#### Luồng xử lý chính (Quy trình duyệt tài liệu):
1. Admin đăng nhập vào Admin Dashboard, mở mục "Kiểm duyệt tài liệu" (Document Moderation).
2. Hệ thống hiển thị danh sách tài liệu có trạng thái `public_pending`.
3. Admin nhấp vào một tài liệu để mở trình xem văn bản, kiểm tra:
   - Tính phù hợp nội dung (không vi phạm bản quyền thô bạo, không có nội dung độc hại/spam).
   - Tính chính xác về danh mục (Đúng Ngành học, Môn học, Chương).
4. Trường hợp 1: Tài liệu hợp lệ $\rightarrow$ Admin nhấn "Phê duyệt" (Approve).
   - Trạng thái tài liệu chuyển sang `public_approved`.
   - Hệ thống gửi thông báo chúc mừng đến sinh viên đề xuất.
   - Tài liệu xuất hiện trên Thư viện công khai cho tất cả sinh viên tiếp cận.
5. Trường hợp 2: Tài liệu không đạt $\rightarrow$ Admin nhấn "Từ chối" (Reject), nhập lý do (Ví dụ: "File bị lỗi font / Nội dung trùng lặp").
   - Trạng thái chuyển sang `public_rejected`, lưu lý do vào `rejection_reason`.
   - Hệ thống gửi thông báo đến sinh viên kèm lý do từ chối. Tài liệu vẫn nằm trong Thư viện cá nhân của sinh viên, chỉ không được đưa lên Thư viện công khai.
