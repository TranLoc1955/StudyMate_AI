# 04. QUY TẮC NGHIỆP VỤ HỆ THỐNG (BUSINESS RULES)
## Dự án: StudyMate AI

---

## 1. Nhóm quy tắc Xác thực & Phân quyền (Authentication & Authorization - BR-AUTH)

- **BR-AUTH-01 (Độ phức tạp mật khẩu):** Mật khẩu người dùng phải có độ dài tối thiểu 8 ký tự, tối đa 64 ký tự, chứa ít nhất một chữ cái in hoa, một chữ cái thường, một chữ số và một ký tự đặc biệt (`!@#$%^&*()_+~`).
- **BR-AUTH-02 (Mã hóa mật khẩu):** Mật khẩu phải được băm bằng thuật toán `bcrypt` với cost factor tối thiểu là 12 trước khi lưu vào CSDL. Nghiêm cấm lưu mật khẩu thô (plaintext) dưới mọi hình thức.
- **BR-AUTH-03 (Chống tấn công dò mật khẩu - Brute Force):** Nếu một tài khoản hoặc một địa chỉ IP đăng nhập sai 5 lần liên tiếp trong khoảng thời gian 15 phút, tài khoản/IP đó sẽ bị tạm khóa đăng nhập trong vòng 15 phút.
- **BR-AUTH-04 (Thời hạn phiên làm việc):** 
  - Phiên làm việc (Session/Access Token) có thời hạn hiệu lực tối đa là 2 giờ nếu không hoạt động.
  - Phiên "Ghi nhớ đăng nhập" (Remember Me) sử dụng Refresh Token lưu trong HttpOnly Cookie có thời hạn 30 ngày.
- **BR-AUTH-05 (Liên kết Google OAuth):** Nếu tài khoản Google có email trùng khớp với một tài khoản cục bộ đã tồn tại, hệ thống tự động liên kết tài khoản đó với Google ID sau khi xác minh email thành công, tránh trùng lặp tài khoản.
- **BR-AUTH-06 (Phân định phạm vi dữ liệu - Data Isolation):**
  - Người dùng vai trò `Student` chỉ có quyền xem, sửa, xóa dữ liệu thuộc sở hữu của chính mình (`user_id = current_user_id`) và dữ liệu dùng chung đã duyệt (`visibility = 'public_approved'`).
  - Người dùng vai trò `Admin` có quyền quản lý toàn hệ thống nhưng **không có quyền mặc định** đọc trộm ghi chú riêng tư (`study_notes`), tin nhắn trò chuyện riêng tư (`conversation_messages`) hoặc tài liệu riêng tư (`visibility = 'private'`) của sinh viên.

---

## 2. Nhóm quy tắc Thư viện & Tài liệu (Knowledge Library - BR-DOC)

- **BR-DOC-01 (Định dạng & Dung lượng hợp lệ):**
  - Hệ thống chỉ chấp nhận các định dạng tệp: `.pdf`, `.docx`, `.pptx`, `.txt`, `.jpg`, `.jpeg`, `.png`.
  - Dung lượng tệp tối đa cho một lần tải lên là **25MB**.
  - Kiểm tra MIME type từ nội dung tệp thực tế (`fileinfo`), không dựa vào phần mở rộng tệp do người dùng cung cấp.
- **BR-DOC-02 (Ràng buộc cấu trúc hàn lâm):** Mọi tài liệu đề xuất công khai bắt buộc phải liên kết với một Chương mục (`chapter_id`) hợp lệ trong hệ thống phân loại: Ngành học $\rightarrow$ Môn học $\rightarrow$ Chương mục. Tài liệu cá nhân có thể để trống chương mục nhưng khuyến khích gán nhãn.
- **BR-DOC-03 (Vòng đời hiển thị tài liệu - Visibility Lifecycle):**
  - Mặc định khi tải lên: `visibility = 'private'`.
  - Khi sinh viên gửi đề xuất chia sẻ: Chuyển sang `visibility = 'public_pending'`. Sinh viên không thể chỉnh sửa tệp gốc khi đang chờ duyệt.
  - Admin phê duyệt: Chuyển sang `visibility = 'public_approved'`. Tệp hiển thị trên Thư viện công khai cho tất cả người dùng.
  - Admin từ chối: Chuyển sang `visibility = 'public_rejected'`, bắt buộc kèm nội dung lý do (`rejection_reason`). Tài liệu quay lại trạng thái riêng tư của sinh viên.
- **BR-DOC-04 (Xử lý xóa tài liệu):** Khi sinh viên xóa tài liệu cá nhân:
  - Tệp vật lý được chuyển vào thư mục tạm hoặc gắn cờ `deleted_at` (Soft Delete).
  - Bản ghi metadata trong MySQL được gắn cờ xóa.
  - Các vectors tương ứng trong ChromaDB bị xóa hoặc gắn thẻ vô hiệu hóa để không xuất hiện trong kết quả tìm kiếm ngữ nghĩa.
  - Nếu tài liệu đã là `public_approved`, việc xóa cần được đánh dấu để Admin kiểm tra hoặc chuyển quyền sở hữu sang tài khoản chung của hệ thống nhằm bảo tồn tri thức cho các sinh viên khác đang sử dụng.

---

## 3. Nhóm quy tắc Xử lý AI & Trợ lý học tập (AI Engine & Assistant - BR-AI)

- **BR-AI-01 (Hạn ngạch AI Demo cho Guest):** Người dùng chưa đăng nhập (Guest) được phép gửi tối đa **5 câu hỏi Demo/ngày** dựa trên địa chỉ IP. Vượt quá giới hạn, hệ thống yêu cầu đăng ký/đăng nhập để tiếp tục.
- **BR-AI-02 (Thông số phân đoạn văn bản - Text Chunking):**
  - Kích thước đoạn (Chunk size): Chuẩn hóa từ 600 đến 800 tokens.
  - Độ gối đầu (Chunk overlap): 100 đến 150 tokens để bảo toàn ngữ cảnh liên tục giữa các đoạn liền kề.
  - Sử dụng giải thuật `RecursiveCharacterTextSplitter` chia theo thứ tự ưu tiên: Đoạn văn (`\n\n`), Dòng (`\n`), Câu (`. `), Từ (` `).
- **BR-AI-03 (Tiêu chuẩn truy xuất RAG - Retrieval Standards):**
  - Số lượng đoạn trích xuất ($K$): Lấy tối đa 5 đoạn có độ tương đồng Cosine Similarity cao nhất ($K=5$).
  - Ngưỡng độ tương đồng tối thiểu (Relevance Threshold): $\ge 0.65$. Nếu không có đoạn nào đạt ngưỡng, AI phải thông báo rõ: *"Tài liệu không đề cập đến thông tin này. Sau đây là giải thích dựa trên kiến thức chung..."*.
- **BR-AI-04 (Bắt buộc trích dẫn nguồn - Mandatory Citations):** Mọi phản hồi ở chế độ *Document-based Learning Mode* phải đính kèm danh sách thẻ trích dẫn gồm: Tên tài liệu, số trang cụ thể, và ID của chunk tham chiếu.
- **BR-AI-05 (Giám sát hạn ngạch Token):** Mỗi lệnh gọi AI phải được ghi nhận vào `ai_usage_logs` gồm: `user_id`, `feature_name`, `provider`, `model_name`, `prompt_tokens`, `completion_tokens`, `latency_ms` để kiểm soát chi phí API.

---

## 4. Nhóm quy tắc Trắc nghiệm & Flashcard (Quiz & Flashcards - BR-QUIZ)

- **BR-QUIZ-01 (Quy chuẩn tạo đề trắc nghiệm):**
  - Số câu hỏi cho một bài quiz: Cho phép chọn 5, 10, 15, 20 hoặc 30 câu.
  - Mỗi câu hỏi bắt buộc có 4 phương án lựa chọn (A, B, C, D) và chỉ duy nhất 1 đáp án đúng.
  - Bắt buộc phải có lời giải thích chi tiết (Explanation) và thẻ phân loại chủ đề (Topic Tag) cho mỗi câu hỏi do AI sinh ra.
- **BR-QUIZ-02 (Công thức tính điểm trắc nghiệm):**
  $$\text{Score} = \left(\frac{\text{Số câu trả lời đúng}}{\text{Tổng số câu hỏi của đề}}\right) \times 100$$
  Thang điểm chuẩn hóa theo hệ 100 (làm tròn 2 chữ số thập phân).
- **BR-QUIZ-03 (Thuật toán ôn tập Flashcard lặp lại ngắt quãng - SM-2 Modified):**
  - Người dùng đánh giá mức độ ghi nhớ qua 4 nút: `Again (0)`, `Hard (1)`, `Good (2)`, `Easy (3)`.
  - Khoảng thời gian ôn lại tiếp theo ($I$ - Interval tính theo ngày):
    - Lần 1: $I(1) = 1$ ngày.
    - Lần 2: $I(2) = 6$ ngày.
    - Lần $n$ ($n > 2$): $I(n) = I(n-1) \times EF$ (trong đó $EF$ là hệ số dễ nhớ - Ease Factor, khởi tạo mặc định là $2.50$, giá trị tối thiểu không dưới $1.30$).
  - Nếu chọn `Again`: Đặt lại chu kỳ ôn tập về $I = 1$ ngày.

---

## 5. Nhóm quy tắc Năng suất học tập (Productivity - BR-PROD)

- **BR-PROD-01 (Vòng đời nhiệm vụ - Task Lifecycle):** Nhiệm vụ gồm 4 trạng thái: `todo` $\rightarrow$ `in_progress` $\rightarrow$ `completed` (hoặc `cancelled`). Khi hoàn thành, hệ thống tự động gán nhãn thời gian `completed_at = NOW()`.
- **BR-PROD-02 (Chuẩn quy trình Pomodoro):**
  - Phiên tập trung (Focus Session): Mặc định 25 phút.
  - Nghỉ ngắn (Short Break): Mặc định 5 phút.
  - Nghỉ dài (Long Break): Mặc định 15 phút sau mỗi 4 chu kỳ tập trung liên tiếp.
  - Chỉ những phiên tập trung hoàn thành trọn vẹn (không bị hủy ngang trước 80% thời lượng) mới được ghi nhận thời gian học thực tế vào báo cáo học tập.

---

## 6. Nhóm quy tắc Đồng bộ Google Calendar (Sync - BR-SYNC)

- **BR-SYNC-01 (Bảo mật Token OAuth):** `access_token` và `refresh_token` nhận từ Google OAuth phải được mã hóa bằng thuật toán `AES-256-CBC` với Secret Key lưu trữ trong biến môi trường máy chủ trước khi lưu vào CSDL.
- **BR-SYNC-02 (Cơ chế đồng bộ hai chiều):**
  - *Chiều đẩy (Push - StudyMate $\rightarrow$ Google):* Bất kỳ tác vụ nào có gắn hạn chót (Due date) và giờ cụ thể sẽ tự động được tạo/cập nhật thành sự kiện trên Google Calendar.
  - *Chiều kéo (Pull - Google $\rightarrow$ StudyMate):* Chạy định kỳ thông qua Cron Job (15 phút/lần) sử dụng `sync_token` của Google API.
- **BR-SYNC-03 (Giải quyết xung đột - Conflict Resolution):** Trong trường hợp xảy ra xung đột chỉnh sửa cùng lúc ở cả hai nơi, dữ liệu có thời điểm chỉnh sửa mới hơn (`updated_at` lớn hơn) sẽ được ưu tiên làm nguồn sự thật (Last-Write-Wins).

---

## 7. Nhóm quy tắc Thông báo & Cấu hình (Notification - BR-NOTIF)

- **BR-NOTIF-01 (Ưu tiên kênh thông báo):** Thông báo trên Web (In-app) luôn được khởi tạo mặc định. Kênh Email và Telegram chỉ được kích hoạt khi người dùng bật cờ tương ứng trong bảng `notification_preferences` và tài khoản đã được xác thực kênh đó.
- **BR-NOTIF-02 (Chống spam thông báo):** Không gửi quá 5 tin nhắn thông báo Telegram/Email cho cùng một người dùng trong vòng 1 giờ đối với các thông báo không thuộc nhóm khẩn cấp bảo mật.
- **BR-NOTIF-03 (Thời hạn lưu trữ thông báo):** Các thông báo đã đọc được lưu trữ tối đa 60 ngày. Thông báo chưa đọc được lưu trữ tối đa 180 ngày trước khi được tự động dọn dẹp bằng tác vụ định kỳ.
