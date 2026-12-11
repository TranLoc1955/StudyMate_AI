# ĐÁNH GIÁ AN TOÀN VÀ BẢO MẬT HỆ THỐNG
## (SECURITY REVIEW REPORT)
### Dự án: StudyMate AI – *Your Personal Intelligent Learning Workspace*

---

## 1. Tóm tắt Đánh giá Bảo mật

| Hạng mục An ninh | Trạng thái | Đánh giá Rủi ro | Giải pháp Phòng vệ Đã Áp dụng |
| :--- | :---: | :---: | :--- |
| **SQL Injection (SQLi)** | **AN TOÀN** | Thấp | 100% câu truy vấn sử dụng PDO Prepared Statements và bind tham số chặt chẽ. Không nối chuỗi trực tiếp vào SQL. |
| **Cross-Site Scripting (XSS)** | **AN TOÀN** | Thấp | Toàn bộ dữ liệu do người dùng và AI sinh ra đều được lọc qua hàm `escapeHtml()` trước khi hiển thị ra DOM. |
| **Broken Access Control & IDOR** | **AN TOÀN** | Thấp | Mọi thao tác xem, sửa, xóa tài liệu cá nhân, ghi chú, nhiệm vụ, hội thoại đều bắt buộc kiểm tra điều kiện `user_id = :uid`. |
| **Role-Based Access (RBAC)** | **AN TOÀN** | Thấp | `RoleMiddleware` chặn tuyệt đối sinh viên truy cập các route quản trị (`/api/v1/admin/*`), trả về HTTP 403 Forbidden. |
| **File Upload Security** | **AN TOÀN** | Thấp | Kiểm tra phần mở rộng theo whitelist, kiểm tra MIME finfo, đổi tên ngẫu nhiên hash 32-char, lưu ngoài thư mục `public/`. |
| **Authentication & Tokens** | **AN TOÀN** | Thấp | Băm mật khẩu bCrypt (cost 12), quản lý Bearer Token 64-char ngẫu nhiên có kiểm tra trạng thái tài khoản `active`. |
| **API Rate Limiting** | **AN TOÀN** | Thấp | AI Demo công khai giới hạn 5 truy vấn/ngày/IP, lưu lịch sử và kiểm tra thời gian thực trong cơ sở dữ liệu. |
| **AI Secret Key Exposure** | **AN TOÀN** | Thấp | API Key và `X-Internal-Secret-Key` nằm trong file `.env` phía server, không bao giờ gửi về phía client frontend. |

---

## 2. Phân tích Chi tiết Các Lỗ hổng và Biện pháp Phòng ngự

### 2.1 Phòng chống SQL Injection (SQLi)
- **Cơ chế:** Toàn bộ tầng Controller tương tác với cơ sở dữ liệu qua lớp `Database::query()`, `Database::queryOne()` và `Database::execute()`. Tất cả đều sử dụng PDO Prepared Statements:
  ```php
  $sql = "SELECT * FROM documents WHERE id = :id AND user_id = :uid AND deleted_at IS NULL";
  Database::queryOne($sql, ['id' => $docId, 'uid' => $user['id']]);
  ```
- **Kiểm thử thực tế (TC-SEC-05):** Thử nghiệm truyền chuỗi payload `' OR '1'='1` vào tham số tìm kiếm tài liệu. Kết quả: Hệ thống xử lý chuỗi ký tự an toàn, không làm biến đổi logic câu lệnh SQL và trả về HTTP 200 với kết quả lọc chính xác.

### 2.2 Phòng chống Insecure Direct Object References (IDOR)
- **Cơ chế:** Sinh viên chỉ có quyền truy cập vào các tài nguyên do chính mình tạo ra. Khi truy vấn tài nguyên theo ID, hệ thống luôn ràng buộc `AND user_id = :uid`:
  - **Ghi chú học tập (Study Notes):**
    `UPDATE study_notes SET ... WHERE id = :id AND user_id = :uid`
  - **Cuộc hội thoại AI (Conversations):**
    `SELECT * FROM conversations WHERE id = :id AND user_id = :uid AND deleted_at IS NULL`
  - **Kế hoạch học tập (Tasks):**
    `UPDATE study_tasks SET deleted_at = NOW() WHERE id = :id AND user_id = :uid`
- **Kiểm thử thực tế (TC-SEC-03 & TC-SEC-04):** Sinh viên B gửi request sửa ghi chú hoặc đọc tin nhắn của Sinh viên A. Hệ thống lập tức chặn và trả về HTTP 404/403. Không thể đọc hay sửa chéo dữ liệu của nhau.

### 2.3 Bảo mật Tải lên Tệp tin (File Upload Security)
- **Whitelist định dạng:** Chỉ chấp nhận các phần mở rộng phục vụ giáo trình học tập: `pdf`, `docx`, `pptx`, `txt`, `jpg`, `jpeg`, `png`.
- **Kiểm tra MIME sâu (Deep Inspection):** Sử dụng hàm `finfo_file(finfo_open(FILEINFO_MIME_TYPE), $tmpPath)` để xác thực bản chất nhị phân của tệp, ngăn chặn kỹ thuật đổi đuôi `evil.php` thành `evil.pdf`.
- **Cách ly thư mục lưu trữ:** Tệp tin tải lên được lưu tại thư mục:
  ```
  storage/documents/{user_id}/{safe_hash_filename}.{ext}
  ```
  Thư mục này nằm hoàn toàn bên ngoài thư mục `public/` (Web Root). Kẻ tấn công không thể duyệt đường dẫn trực tiếp qua trình duyệt web để kích hoạt mã độc.
- **Giới hạn dung lượng:** Chặn các file vượt quá 25MB nhằm ngăn ngừa tấn công làm cạn kiệt tài nguyên đĩa (Disk Exhaustion).

### 2.4 Kiểm soát Quyền hạn Quản trị viên và Quyền riêng tư của Sinh viên
- **Phân tách quyền hạn:** Quản trị viên hệ thống có nhiệm vụ điều hành hạ tầng, thống kê lượng token sử dụng, quản lý tài khoản và duyệt tài liệu đề xuất công khai.
- **Bảo vệ quyền riêng tư:** Hệ thống **không** cung cấp bất kỳ API nào cho phép Quản trị viên đọc lén các ghi chú cá nhân, các cuộc hội thoại học tập riêng tư hay danh sách nhiệm vụ của sinh viên. Dữ liệu cá nhân của sinh viên được bảo vệ tuyệt đối.

### 2.5 Bảo vệ API Key và Giao tiếp Nội bộ Microservice
- **Ẩn danh API Key:** `GEMINI_API_KEY` chỉ được đọc bởi Python FastAPI Service thông qua biến môi trường. Frontend thuần không bao giờ nhận được key này.
- **Xác thực Microservice Nội bộ:** Các endpoint xử lý vector và RAG query của Python FastAPI Service chỉ tiếp nhận yêu cầu có header hợp lệ:
  `X-Internal-Secret-Key: sm_internal_secure_token_987654321`.
  Các request không có token bí mật sẽ bị từ chối bằng mã **HTTP 403 Forbidden**.

---

## 3. Các Rủi ro Còn lại và Biện pháp Khuyến nghị

1. **Giao thức HTTPS trên Môi trường Production:**
   - *Hiện trạng:* Trên môi trường phát triển (Localhost), hệ thống đang chạy qua HTTP không mã hóa.
   - *Khuyến nghị:* Khi triển khai trên Internet (Production), bắt buộc cấu hình Reverse Proxy (Nginx/Cloudflare) có chứng chỉ SSL/TLS (HTTPS) để mã hóa toàn bộ lưu lượng dữ liệu và Bearer Token trên đường truyền.
2. **Quản lý Hạn mức Token Gemini Thương mại:**
   - *Hiện trạng:* Hệ thống đang tích hợp rate limit IP cho Demo công khai và ghi nhận token usage vào `ai_usage_logs`.
   - *Khuyến nghị:* Cần thiết lập hạn mức chi tiêu hàng tháng (Budget Alerts) trên Google Cloud Console để tránh phát sinh chi phí ngoài dự kiến khi số lượng người dùng tăng đột biến.
