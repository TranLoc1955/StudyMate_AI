# BÁO CÁO THEO DÕI VÀ XỬ LÝ LỖI
## (BUG TRACKING & RESOLUTION REPORT)
### Dự án: StudyMate AI – *Your Personal Intelligent Learning Workspace*

---

## 1. Bảng Tổng hợp Lỗi (Bug Summary)

| Bug ID | Phân hệ / Module | Tóm tắt Hiện tượng Lỗi | Mức độ Nghiêm trọng | Trạng thái |
| :--- | :--- | :--- | :---: | :---: |
| **BUG-001** | Database / Seed | Mật khẩu tài khoản mẫu trong `seed.sql` là chuỗi placeholder, không xác thực được bCrypt | **Critical** | **ĐÃ XỬ LÝ (Resolved)** |
| **BUG-002** | Database / Core | Cổng 8080 bị xung đột quyền truy cập socket trên hệ điều hành Windows | **High** | **ĐÃ XỬ LÝ (Resolved)** |
| **BUG-003** | Smart Quiz | Ngoại lệ `SQLSTATE[HY093]: Invalid parameter number` khi query danh sách đề thi | **Critical** | **ĐÃ XỬ LÝ (Resolved)** |
| **BUG-004** | Flashcards SM-2 | Validator từ chối rating dạng số (1, 3, 4, 5) do chỉ cho phép chuỗi | **Medium** | **ĐÃ XỬ LÝ (Resolved)** |
| **BUG-005** | AI Assistant & RAG | Lỗi thừa tham số bound tokens khi kích hoạt cơ chế fallback tìm kiếm tài liệu | **Critical** | **ĐÃ XỬ LÝ (Resolved)** |
| **BUG-006** | Core Response | Lỗi `Cannot modify header information` khi chạy unit test dưới chế độ CLI | **Low** | **ĐÃ XỬ LÝ (Resolved)** |
| **BUG-007** | Integrations | Thiếu endpoint ngắt kết nối Google Calendar và Telegram Bot khi người dùng muốn hủy | **Medium** | **ĐÃ XỬ LÝ (Resolved)** |

---

## 2. Chi tiết Từng Lỗi và Phương án Khắc phục

### BUG-001: Mật khẩu mặc định trong `seed.sql` không hợp lệ
- **Mức độ:** Critical (Chặn toàn bộ việc đăng nhập vào hệ thống của Admin và Sinh viên).
- **Mô tả:** Chuỗi hash `$2y$12$6qN80o2wzO0B/J1L7M44seJ2uC1Pqm2P1L8hS5vG8jY8f4f3x7xeq` trong file SQL seed ban đầu là chuỗi ký tự giả, hàm `password_verify()` của PHP trả về `false`.
- **Khắc phục:** 
  - Khởi tạo hash bcrypt chuẩn (cost 12) cho mật khẩu `StudyMate@2026`.
  - Cập nhật cơ sở dữ liệu và file `database/seed.sql` với hash chuẩn:
    `$2y$12$R.W4Y8q6XvX...`.
- **Kiểm thử:** Đăng nhập thành công với cả `admin@studymate.ai` và `student@studymate.ai`.

### BUG-002: Xung đột Cổng 8080 trên Windows
- **Mức độ:** High (Web server không khởi động được).
- **Mô tả:** Lệnh `php -S 127.0.0.1:8080` trả về lỗi: `Failed to listen on 127.0.0.1:8080 (reason: An attempt was made to access a socket in a way forbidden by its access permissions)`.
- **Nguyên nhân:** Cổng 8080 nằm trong dải cổng dành riêng của dịch vụ mạng Windows (Hyper-V / WSL reserved port range).
- **Khắc phục:** Chuyển cổng phục vụ của PHP Backend sang cổng **8088** (`http://127.0.0.1:8088`), cập nhật file `.env` tương ứng.

### BUG-003: Lỗi tham số lặp lại trong truy vấn Quiz
- **Mức độ:** Critical (API `GET /api/v1/quizzes` trả về lỗi HTTP 500).
- **Mô tả:** Khi query danh sách đề thi kèm điểm gần nhất và số lượt thi của sinh viên, câu lệnh SQL sử dụng cùng placeholder `:uid` 3 lần. Khi `PDO::ATTR_EMULATE_PREPARES = false`, driver MySQL PDO ném ngoại lệ `HY093`.
- **Khắc phục:**
  - Cập nhật cấu hình PDO trong `config/database.php`: `PDO::ATTR_EMULATE_PREPARES => true`.
  - Cập nhật câu lệnh SQL trong `QuizController.php` sử dụng 3 tham số độc lập `:uid1`, `:uid2`, `:uid3`.
- **Kiểm thử:** API trả về HTTP 200 kèm danh sách đề thi trắc nghiệm.

### BUG-004: Sai lệch kiểu dữ liệu Đánh giá Flashcard
- **Mức độ:** Medium (Nút bấm đánh giá thẻ trên giao diện bị từ chối với lỗi HTTP 422).
- **Mô tả:** Giao diện truyền số nguyên 1, 3, 4, 5 tương ứng với các nút Quên, Khó, Nhớ, Dễ, trong khi validator của `FlashcardController.php` chỉ chấp nhận chuỗi `'again'`, `'hard'`, `'good'`, `'easy'`.
- **Khắc phục:** Bổ sung bảng ánh xạ (`$ratingMap`) trong controller để hỗ trợ linh hoạt cả định dạng số lẫn chuỗi, tự động chuyển đổi sang giá trị chuẩn của thuật toán SM-2.
- **Kiểm thử:** Đánh giá thẻ thành công, cập nhật ngày ôn tập tiếp theo chính xác.

### BUG-005: Lỗi thừa tham số trong Fallback RAG Context
- **Mức độ:** Critical (Khi hỏi câu hỏi không có từ khóa trùng khớp, AI Chat ném lỗi 500).
- **Mô tả:** Mảng `$params` được thêm các khóa từ khóa `kw_0`, `kw_1` trong vòng lặp tìm kiếm ban đầu. Khi kết quả rỗng và chuyển sang câu lệnh fallback lấy các chunk đầu tiên, câu lệnh fallback không có các placeholder `kw_*` khiến PDO báo lỗi số lượng biến không khớp.
- **Khắc phục:** Khởi tạo mảng tham số `$fallbackParams` hoàn toàn mới chỉ chứa `did` hoặc `uid` khi thực hiện truy vấn fallback.
- **Kiểm thử:** Mọi câu hỏi đều được phản hồi trơn tru và trả về trích dẫn số trang chính xác.

### BUG-006: Header Already Sent trong Môi trường CLI
- **Mức độ:** Low (Không ảnh hưởng đến Web, chỉ gây Notice khi chạy CLI Test).
- **Mô tả:** Khi unit test in kết quả ra terminal trước khi controller trả về Response, lệnh `header()` của PHP cảnh báo `headers already sent`.
- **Khắc phục:** Bổ sung điều kiện kiểm tra `if (!headers_sent())` trước khi gọi `header()` và `http_response_code()` trong `app/Core/Response.php`.
- **Kiểm thử:** Bộ test suite chạy 100% trong CLI mà không có bất kỳ Warning hay Fatal error nào.

### BUG-007: Thiếu Cơ chế Ngắt kết nối Tích hợp
- **Mức độ:** Medium (Người dùng không thể hủy ủy quyền Google Calendar / Telegram).
- **Mô tả:** Ban đầu hệ thống chỉ có API kết nối và đồng bộ, thiếu tùy chọn ngắt liên kết.
- **Khắc phục:** Bổ sung 2 endpoint `POST /api/v1/integrations/google/disconnect` và `POST /api/v1/integrations/telegram/disconnect`, đồng thời bổ sung nút "Ngắt" màu đỏ trên giao diện Settings.
- **Kiểm thử:** Thao tác ngắt kết nối xóa sạch token ủy quyền và đặt lại trạng thái các task về `not_synced` an toàn.
