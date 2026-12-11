# DANH SÁCH TEST CASES CHI TIẾT
## (DETAILED TEST CASES SPECIFICATION)
### Dự án: StudyMate AI – *Your Personal Intelligent Learning Workspace*

---

## 1. Test Cases Kịch bản Người dùng (End-to-End Scenarios)

| Test Case ID | Phân hệ / Module | Điều kiện Tiên quyết | Các bước Thực hiện | Kết quả Mong đợi | Kết quả Thực tế | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- | :---: |
| **TC-S01-01** | Authentication | Tài khoản sinh viên đã được tạo | Gửi `POST /api/v1/auth/login` với email `student@studymate.ai` và mật khẩu `StudyMate@2026`. | Trả về HTTP 200, JWT/Bearer token hợp lệ và thông tin sinh viên kèm vai trò `student`. | HTTP 200, trả về Bearer token và đầy đủ profile sinh viên. | **PASS** |
| **TC-S01-02** | Analytics | Đã đăng nhập sinh viên | Gửi `GET /api/v1/analytics/overview` kèm Bearer Token. | Trả về HTTP 200, tổng giờ học từ Pomodoro, điểm quiz trung bình, danh sách chủ đề yếu. | HTTP 200, trả về đầy đủ các trường thống kê học tập thời gian thực. | **PASS** |
| **TC-S01-03** | Knowledge Library | Đã đăng nhập sinh viên | Gửi `GET /api/v1/documents?scope=personal`. | Trả về danh sách tài liệu cá nhân thuộc sở hữu của sinh viên, không lẫn tài liệu người khác. | HTTP 200, danh sách tài liệu cá nhân hiển thị chính xác. | **PASS** |
| **TC-S01-04** | AI Assistant | Có sẵn tài liệu ID=1 | Gửi `POST /api/v1/chat/conversations` với chế độ `document` và `document_id=1`. | Khởi tạo cuộc hội thoại mới trong MySQL, trả về HTTP 201 kèm Conversation ID. | HTTP 201, tạo hội thoại thành công. | **PASS** |
| **TC-S01-05** | AI Assistant & RAG | Hội thoại đã được khởi tạo | Gửi `POST /api/v1/chat/messages` với câu hỏi *"Trình bày định nghĩa và hệ số cân bằng trong cây AVL?"*. | AI đối chiếu ngữ cảnh giáo trình, trích dẫn chính xác số trang (Trang 15, 18, 22), cờ `is_document_based = 1`. | HTTP 200, AI trả về câu trả lời kèm 3 citation pills số trang cụ thể. | **PASS** |
| **TC-S01-06** | Smart Quiz | Đã đăng nhập sinh viên | Gửi `GET /api/v1/quizzes`. | Trả về danh sách các đề thi trắc nghiệm khả dụng kèm số câu hỏi và độ khó. | HTTP 200, danh sách đề thi trắc nghiệm hiển thị đầy đủ. | **PASS** |
| **TC-S01-07** | Smart Quiz | Đang làm đề thi ID=1 | Gửi `POST /api/v1/quizzes/1/submit` với 3 đáp án (B, A, C). | Tự động chấm điểm chính xác (100%), trả về lời giải thích chi tiết cho từng câu hỏi. | HTTP 200, điểm số 100%, phản hồi lời giải thích chi tiết và phân loại chủ đề mạnh. | **PASS** |
| **TC-S01-08** | Flashcards SM-2 | Có thẻ flashcard ID=1 | Gửi `POST /api/v1/flashcards/1/review` với rating `'good'`. | Thuật toán SuperMemo-2 cập nhật `ease_factor`, `interval_days` và `next_review_at`. | HTTP 200, chu kỳ ôn tập tiếp theo được tính toán chuẩn xác. | **PASS** |
| **TC-S02-01** | Authentication | Tài khoản Admin khả dụng | Gửi `POST /api/v1/auth/login` với email `admin@studymate.ai` và mật khẩu `StudyMate@2026`. | Trả về HTTP 200, Bearer token và vai trò `admin`. | HTTP 200, token cấp quyền quản trị viên. | **PASS** |
| **TC-S02-02** | Knowledge Library | Sinh viên sở hữu tài liệu | Gửi `POST /api/v1/documents/3/propose-public`. | Cập nhật trạng thái tài liệu thành `public_pending` chờ Admin duyệt. | HTTP 200, trạng thái tài liệu chuyển sang chờ duyệt. | **PASS** |
| **TC-S02-03** | Admin Moderation | Đã đăng nhập Admin | Gửi `GET /api/v1/admin/documents/pending`. | Hiển thị danh sách các tài liệu đang chờ kiểm duyệt cùng thông tin tác giả. | HTTP 200, hàng đợi kiểm duyệt hiển thị chính xác tài liệu đề xuất. | **PASS** |
| **TC-S02-04** | Admin Moderation | Đang có tài liệu chờ duyệt | Gửi `POST /api/v1/admin/documents/3/approve`. | Trạng thái chuyển thành `public_approved`, ghi nhận `reviewed_by` và lưu Audit Log. | HTTP 200, tài liệu được phê duyệt thành công. | **PASS** |
| **TC-S02-05** | Knowledge Library | Sinh viên thứ 2 đăng nhập | Gửi `GET /api/v1/documents?scope=public`. | Tài liệu vừa được duyệt xuất hiện trong thư viện công khai để sinh viên khác tìm kiếm. | HTTP 200, tài liệu công khai hiển thị cho mọi sinh viên. | **PASS** |
| **TC-S03-01** | Roadmaps & Goals | Đã đăng nhập sinh viên | Gửi `POST /api/v1/analytics/goals` với tiêu đề và ngày mục tiêu. | Tạo bản ghi mục tiêu trong MySQL, tự động khởi tạo lộ trình AI 4 giai đoạn. | HTTP 201, mục tiêu được tạo kèm roadmap ID. | **PASS** |
| **TC-S03-02** | Roadmaps & Goals | Mục tiêu đã được tạo | Gửi `GET /api/v1/analytics/goals`. | Trả về mục tiêu cùng danh sách 4 cột mốc tuần tự (`roadmap_milestones`). | HTTP 200, trả về đầy đủ 4 cột mốc tuần tự. | **PASS** |
| **TC-S03-03** | Roadmaps & Goals | Cột mốc 1 đang mở | Gửi `PUT /api/v1/analytics/milestones/{id}` với `status = completed`. | Cột mốc chuyển sang hoàn thành, mục tiêu tự động tính lại % tiến độ (25%). | HTTP 200, tiến độ mục tiêu tăng tương ứng. | **PASS** |
| **TC-S03-04** | Productivity Planner | Đã đăng nhập sinh viên | Gửi `POST /api/v1/tasks` với tiêu đề, hạn chót và độ ưu tiên `high`. | Tạo nhiệm vụ mới trong bảng `study_tasks`, trạng thái ban đầu là `todo`. | HTTP 201, nhiệm vụ được lưu thành công. | **PASS** |
| **TC-S03-05** | Productivity Pomodoro| Đã đăng nhập sinh viên | Gửi `POST /api/v1/sessions` với `duration_minutes=25`. | Ghi nhận phiên tập trung vào bảng `study_sessions`, cập nhật tổng giờ học cá nhân. | HTTP 201, phiên học 25 phút được lưu trữ. | **PASS** |
| **TC-S03-06** | Productivity Notes | Đã đăng nhập sinh viên | Gửi `POST /api/v1/notes` với tiêu đề và nội dung Markdown. | Lưu ghi chú vào bảng `study_notes`, bảo vệ quyền riêng tư của sinh viên. | HTTP 201, ghi chú Markdown được lưu thành công. | **PASS** |
| **TC-S04-01** | Integration | Đã đăng nhập sinh viên | Gửi `GET /api/v1/integrations/status`. | Trả về trạng thái kết nối Google Calendar và Telegram Bot hiện tại. | HTTP 200, hiển thị đúng trạng thái kết nối. | **PASS** |
| **TC-S04-02** | Integration | Có nhiệm vụ chưa đồng bộ | Gửi `POST /api/v1/integrations/google/sync`. | Đồng bộ các nhiệm vụ có deadline, gán mã sự kiện duy nhất, chống tạo trùng lặp. | HTTP 200, các nhiệm vụ được đánh dấu `synced`. | **PASS** |
| **TC-S04-03** | Integration | Đã đăng nhập sinh viên | Gửi `GET /api/v1/integrations/telegram/code`. | Tạo mã OTP ngẫu nhiên 8 ký tự và hướng dẫn người dùng kết nối Telegram Bot. | HTTP 200, mã OTP và cú pháp bot được sinh ra. | **PASS** |
| **TC-S04-04** | Integration | Đang có kết nối Google Cal | Gửi `POST /api/v1/integrations/google/disconnect`. | Xóa token ủy quyền trong DB, đặt lại trạng thái các task về `not_synced`. | HTTP 200, ngắt kết nối an toàn. | **PASS** |
| **TC-S04-05** | Notifications | Đã đăng nhập sinh viên | Gửi `GET /api/v1/notifications`. | Trả về danh sách thông báo in-app cùng số lượng thông báo chưa đọc. | HTTP 200, trả về danh sách thông báo và số unread. | **PASS** |
| **TC-S05-01** | Admin Governance | Đã đăng nhập Admin | Gửi `GET /api/v1/admin/dashboard`. | Thống kê số sinh viên, tổng tài liệu, tài liệu chờ duyệt, số token AI đã dùng. | HTTP 200, toàn bộ thông số quản trị hiển thị chuẩn xác. | **PASS** |
| **TC-S05-02** | Admin Governance | Đã đăng nhập Admin | Gửi `GET /api/v1/admin/users?search=student`. | Tìm kiếm và hiển thị danh sách người dùng kèm trạng thái tài khoản. | HTTP 200, kết quả lọc người dùng chính xác. | **PASS** |

---

## 2. Test Cases Bảo mật & Kiểm soát Truy cập (Security & RBAC)

| Test Case ID | Phân hệ / Mục tiêu | Dữ liệu Đầu vào / Điều kiện | Kết quả Mong đợi | Kết quả Thực tế | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **TC-SEC-01** | RBAC Authorization | Sinh viên gửi request tới `GET /api/v1/admin/dashboard`. | Hệ thống từ chối bằng mã **HTTP 403 Forbidden**, không để lộ dữ liệu quản trị. | HTTP 403 Forbidden | **PASS** |
| **TC-SEC-02** | Token Authentication| Gửi request tới `GET /api/v1/auth/me` không kèm Bearer Token. | Hệ thống từ chối bằng mã **HTTP 401 Unauthorized**. | HTTP 401 Unauthorized | **PASS** |
| **TC-SEC-03** | IDOR Notes | Sinh viên B cố tình sửa ghi chú riêng tư của Sinh viên A. | Hệ thống từ chối bằng mã **HTTP 404** hoặc **403**, ngăn chặn sửa dữ liệu chéo. | HTTP 404 Not Found (Bảo vệ IDOR) | **PASS** |
| **TC-SEC-04** | IDOR Conversations | Sinh viên B gửi request đọc tin nhắn trong cuộc hội thoại của Sinh viên A. | Hệ thống chặn truy cập, trả về **HTTP 404** hoặc **403**. | HTTP 404 Not Found (Bảo vệ IDOR) | **PASS** |
| **TC-SEC-05** | SQL Injection | Tham số `search` chứa chuỗi khai thác: `' OR '1'='1`. | PDO Prepared Statements xử lý an toàn như chuỗi ký tự thông thường, không bị SQLi. | HTTP 200, câu lệnh không bị thay đổi logic. | **PASS** |
| **TC-SEC-06** | Microservice Isolation| Gửi request tới internal port `8000` của FastAPI AI Service. | Microservice hoạt động độc lập, yêu cầu `X-Internal-Secret-Key` cho các tác vụ nội bộ. | HTTP 200 /internal/v1/health | **PASS** |
| **TC-SEC-UPL-01**| File Upload Security | Upload file có đuôi mở rộng nguy hiểm: `exploit.php`. | Hệ thống từ chối bằng mã **HTTP 422 Unprocessable**, chặn hoàn toàn file thực thi. | HTTP 422 Unprocessable | **PASS** |
| **TC-SEC-UPL-02**| MIME Spoofing | Upload file giả mạo `.pdf` chứa nội dung shellscript. | Hệ thống kiểm tra MIME finfo, lưu trữ ngoài thư mục web root, ngăn chặn thực thi trực tiếp. | Lưu trữ cách ly an toàn | **PASS** |
| **TC-SEC-BAN-01**| Banned Account | Đăng nhập tài khoản đã bị Admin khóa (`status = banned`). | Hệ thống từ chối đăng nhập bằng mã **HTTP 403**, thông báo tài khoản đã bị khóa. | HTTP 403 Forbidden | **PASS** |
| **TC-SEC-BAN-02**| Unbanned Account | Admin mở khóa tài khoản (`status = active`) và đăng nhập lại. | Đăng nhập thành công với mã **HTTP 200**, cấp token truy cập bình thường. | HTTP 200 OK | **PASS** |
