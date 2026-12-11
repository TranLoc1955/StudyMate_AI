# 12. TIÊU CHÍ CHẤP NHẬN BÀN GIAO (ACCEPTANCE CRITERIA)
## Dự án: StudyMate AI

Tài liệu này xác định các tiêu chí nghiệm thu kiểm thử (Acceptance Criteria - AC) chi tiết theo chuẩn **Given - When - Then** và Bảng kiểm chất lượng (Quality Checklist) cho toàn bộ 10 module chức năng.

---

## 1. Tiêu chí Nghiệm thu theo Module Chức năng

---

### Module M01: Public Website & AI Demo
- **AC-M01-01 (Hiển thị trang chủ):**
  - **Given:** Người dùng truy cập trang chủ qua trình duyệt.
  - **When:** Trang tải xong.
  - **Then:** Hiển thị đầy đủ Slogan "Your Personal Intelligent Learning Workspace", giới thiệu tính năng, thanh điều hướng Đăng ký/Đăng nhập và widget AI Demo.
- **AC-M01-02 (Giới hạn AI Demo cho Guest):**
  - **Given:** Người dùng là Guest (chưa đăng nhập).
  - **When:** Người dùng gửi câu hỏi thứ 5 trong ngày vào AI Demo.
  - **Then:** Hệ thống phản hồi bình thường.
  - **When:** Người dùng gửi câu hỏi thứ 6 trong ngày từ cùng địa chỉ IP đó.
  - **Then:** Hệ thống chặn cuộc gọi, hiển thị modal thông báo: "Bạn đã dùng hết 5 lượt trải nghiệm miễn phí hôm nay. Vui lòng đăng ký tài khoản để tiếp tục không giới hạn."

---

### Module M02: Authentication & Authorization
- **AC-M02-01 (Đăng ký tài khoản hợp lệ):**
  - **Given:** Người dùng nhập email chưa tồn tại, mật khẩu đạt chuẩn (>=8 ký tự, chữ hoa, số, ký tự đặc biệt).
  - **When:** Nhấn "Đăng ký".
  - **Then:** Bản ghi được tạo trong `users` với `status = 'pending_verification'`, mật khẩu được băm `bcrypt` (cost 12), hệ thống gửi email xác thực kích hoạt.
- **AC-M02-02 (Bảo vệ phân quyền - RBAC):**
  - **Given:** Sinh viên (Role `student`) đã đăng nhập.
  - **When:** Sinh viên cố tình gõ URL `/admin/dashboard` hoặc gọi API `/api/v1/admin/...`.
  - **Then:** Hệ thống chặn ngay lập tức, trả về mã lỗi `403 Forbidden` và ghi nhận một bản ghi cảnh báo bảo mật vào `system_logs`.

---

### Module M03: Student Workspace
- **AC-M03-01 (Hiển thị Dashboard):**
  - **Given:** Sinh viên đăng nhập vào hệ thống.
  - **When:** Vào màn hình Workspace.
  - **Then:** Các số liệu thống kê được hiển thị chính xác theo thời gian thực: Tổng giờ học tuần này, số tài liệu cá nhân, danh sách deadline trong 48 giờ tới, và widget Pomodoro.
- **AC-M03-02 (Cập nhật hồ sơ học tập):**
  - **Given:** Sinh viên chọn chuyên ngành từ danh mục có sẵn và đặt mục tiêu 90 phút học/ngày.
  - **When:** Nhấn "Lưu thay đổi".
  - **Then:** CSDL cập nhật bảng `user_profiles`, thông tin mới được hiển thị ngay mà không cần reload toàn trang.

---

### Module M04: Knowledge Library & Xử lý RAG
- **AC-M04-01 (Kiểm soát tệp tải lên):**
  - **Given:** Sinh viên chọn tệp tải lên.
  - **When:** Tệp có kích thước $> 25\text{MB}$ hoặc phần mở rộng là `.exe`, `.bat`, `.php`.
  - **Then:** Hệ thống từ chối nhận file, hiển thị thông báo lỗi rõ ràng.
  - **When:** Tệp là PDF/DOCX/PPTX/TXT/PNG/JPG $\le 25\text{MB}$.
  - **Then:** Tệp được lưu vào `storage/documents/{user_id}/`, tạo bản ghi MySQL với trạng thái `pending`.
- **AC-M04-02 (Xử lý trích xuất & Vector hóa tự động):**
  - **Given:** Tài liệu tải lên thành công.
  - **When:** FastAPI AI Service hoàn tất trích xuất text và sinh embeddings.
  - **Then:** Bảng `document_chunks` chứa danh sách các đoạn văn bản kèm số trang; ChromaDB được bổ sung các vectors tương ứng; trạng thái tài liệu chuyển sang `completed`.
- **AC-M04-03 (Quy trình kiểm duyệt tài liệu công khai):**
  - **Given:** Tài liệu ở trạng thái `public_pending`.
  - **When:** Admin bấm "Duyệt" (Approve).
  - **Then:** Trạng thái tài liệu chuyển sang `public_approved`, tài liệu lập tức xuất hiện trên Thư viện công khai của tất cả sinh viên, tác giả nhận được thông báo in-app.
  - **When:** Admin bấm "Từ chối" (Reject) và nhập lý do.
  - **Then:** Trạng thái chuyển sang `public_rejected`, tác giả nhận thông báo kèm lý do từ chối.

---

### Module M05: AI Learning Assistant
- **AC-M05-01 (Hỏi đáp RAG có trích dẫn nguồn):**
  - **Given:** Sinh viên đang ở chế độ *Document-based Learning Mode* và đã chọn 1 giáo trình PDF.
  - **When:** Sinh viên đặt câu hỏi về một khái niệm có trong giáo trình.
  - **Then:** Phản hồi của AI trả về nội dung chính xác và gắn kèm các badge trích dẫn (ví dụ: `[Tên tài liệu, Trang 34]`). Click vào badge sẽ tự động mở xem đúng trang tài liệu đó.
- **AC-M05-02 (Chế độ Gia sư Exercise Tutor Mode):**
  - **Given:** Sinh viên chọn chế độ *Exercise Tutor Mode* và gửi một đề bài tập.
  - **When:** AI tiếp nhận câu hỏi.
  - **Then:** AI không giải hộ trọn vẹn kết quả mà chỉ ra các bước tư duy, công thức cần áp dụng và đặt câu hỏi gợi mở cho sinh viên tự giải quyết.

---

### Module M06: Smart Quiz & Flashcards
- **AC-M06-01 (Tạo đề trắc nghiệm AI):**
  - **Given:** Sinh viên chọn tài liệu đã xử lý, chọn cấu hình 10 câu, độ khó Medium.
  - **When:** Nhấn "Tạo Quiz bằng AI".
  - **Then:** Trong vòng $\le 10$ giây, hệ thống trả về đề thi gồm đúng 10 câu hỏi, mỗi câu 4 lựa chọn (A, B, C, D) kèm đáp án đúng, lời giải thích và topic tag.
- **AC-M06-02 (Chấm điểm & Phân tích điểm yếu):**
  - **Given:** Sinh viên hoàn thành 10 câu và nhấn "Nộp bài".
  - **When:** Hệ thống xử lý chấm điểm.
  - **Then:** Hiển thị điểm số theo thang 100, hiển thị lời giải chi tiết từng câu, tự động phân loại các câu sai thành danh sách "Weak Topics" và lưu vào lịch sử làm bài.
- **AC-M06-03 (Thuật toán ôn tập Flashcard SM-2):**
  - **Given:** Sinh viên ôn một thẻ flashcard và bấm nút `Good`.
  - **When:** Hệ thống tính toán chu kỳ lặp lại.
  - **Then:** Trường `interval_days` tăng lên theo hệ số `ease_factor`, `next_review_at` được dời về tương lai chuẩn xác.

---

### Module M07: Study Productivity
- **AC-M07-01 (Chu kỳ Pomodoro):**
  - **Given:** Sinh viên bật phiên Pomodoro 25 phút.
  - **When:** Đồng hồ chạy hết 25:00.
  - **Then:** Phát âm thanh chuông báo, hiển thị thông báo "Hoàn thành phiên tập trung!", ghi nhận bản ghi `completed` 25 phút vào `study_sessions`, và tự động chuyển sang chế độ Nghỉ ngắn 5 phút.
- **AC-M07-02 (Ghi chú Markdown):**
  - **Given:** Sinh viên viết ghi chú bằng cú pháp Markdown (tiêu đề, danh sách, công thức KaTeX, đoạn code).
  - **When:** Nhấn lưu.
  - **Then:** Giao diện render chính xác định dạng văn bản giàu, dữ liệu lưu an toàn vào `study_notes`.

---

### Module M08: AI Personalization & Analytics
- **AC-M08-01 (Sinh Lộ trình học tập AI):**
  - **Given:** Sinh viên đặt mục tiêu "Ôn thi Giữa kỳ trong 4 tuần".
  - **When:** Nhấn "Xây dựng lộ trình".
  - **Then:** AI sinh ra lộ trình gồm 4 cột mốc (Milestones), mỗi cột mốc có nhiệm vụ chi tiết và deadline dự kiến.
- **AC-M08-02 (Khuyến nghị thích ứng thích nghi):**
  - **Given:** Sinh viên có 2 nhiệm vụ trong cột mốc bị quá hạn hoặc làm bài quiz môn đó dưới 50%.
  - **When:** Sinh viên mở lộ trình học tập.
  - **Then:** Hiển thị banner khuyến nghị từ AI đề xuất kéo dãn tiến độ và gợi ý tài liệu ôn tập củng cố.

---

### Module M09: Integrations & Notifications
- **AC-M09-01 (Đồng bộ Google Calendar):**
  - **Given:** Sinh viên đã kết nối tài khoản Google Calendar.
  - **When:** Sinh viên tạo một nhiệm vụ học tập có ngày giờ hết hạn trên StudyMate AI.
  - **Then:** Trên Google Calendar của sinh viên xuất hiện một Event tương ứng trong vòng $\le 5$ giây, và `study_tasks.sync_status` chuyển thành `synced`.
- **AC-M09-02 (Thông báo Telegram):**
  - **Given:** Sinh viên đã liên kết Telegram Bot và bật tùy chọn nhận tin.
  - **When:** Tài liệu do sinh viên đề xuất được Admin phê duyệt.
  - **Then:** Bot Telegram gửi ngay một tin nhắn thông báo chúc mừng đến điện thoại của sinh viên.

---

### Module M10: Admin Management
- **AC-M10-01 (Giám sát hạn ngạch AI Token):**
  - **Given:** Admin truy cập trang Quản trị AI Usage.
  - **When:** Xem báo cáo tháng hiện tại.
  - **Then:** Hiển thị tổng số tokens đã tiêu thụ phân bổ theo từng tính năng (Chat, Quiz, Tóm tắt), chi phí ước tính, và danh sách các lần gọi thất bại kèm error logs.
- **AC-M10-02 (Bảo vệ dữ liệu riêng tư của sinh viên):**
  - **Given:** Admin đăng nhập trang quản trị.
  - **When:** Admin duyệt qua các danh mục quản lý.
  - **Then:** Không tồn tại bất kỳ màn hình hoặc tính năng nào cho phép Admin xem trộm nội dung ghi chú cá nhân (`study_notes`), tin nhắn trò chuyện cá nhân (`conversation_messages`) hoặc các tài liệu riêng tư (`visibility = 'private'`).

---

## 2. Tiêu chuẩn Kỹ thuật Bắt buộc (Technical Compliance Checklist)

| STT | Tiêu chuẩn kỹ thuật | Yêu cầu bắt buộc | Trạng thái đạt |
| :---: | :--- | :--- | :---: |
| 1 | **Frontend Framework** | Tuyệt đối không dùng React, Vue, Angular, Next.js. Chỉ dùng HTML5, CSS3, Vanilla JS thuần. | **TUÂN THỦ** |
| 2 | **Backend Architecture** | PHP 8.2+ thuần, kiến trúc MVC tinh gọn, kết nối CSDL qua PDO Prepared Statements. | **TUÂN THỦ** |
| 3 | **Database Normalization** | MySQL 8.0+ chuẩn hóa 3NF, đầy đủ PK, FK, Index, Unique, Timestamps. | **TUÂN THỦ** |
| 4 | **Vector Store** | Sử dụng ChromaDB lưu trữ vector embeddings phục vụ RAG. | **TUÂN THỦ** |
| 5 | **AI Microservice** | Python FastAPI chuyên biệt cho tác vụ nặng, OCR, chunking và RAG. | **TUÂN THỦ** |
| 6 | **AI Provider** | Ưu tiên Google Gemini API, có lớp trừu tượng `AIProviderInterface` sẵn sàng tích hợp OpenAI. | **TUÂN THỦ** |
| 7 | **Bảo mật Dữ liệu** | Mật khẩu băm `bcrypt` (cost 12), token Google Calendar mã hóa AES-256, không lưu API key thô trong DB. | **TUÂN THỦ** |
| 8 | **Định dạng Tài liệu** | Hỗ trợ trọn vẹn: PDF, DOCX, PPTX, TXT, JPG, JPEG, PNG. | **TUÂN THỦ** |
