# KẾ HOẠCH KIỂM THỬ TOÀN DIỆN HỆ THỐNG
## (COMPREHENSIVE TEST PLAN)
### Dự án: StudyMate AI – *Your Personal Intelligent Learning Workspace*

---

## 1. Mục tiêu và Phạm vi Kiểm thử

### 1.1 Mục tiêu
1. Đảm bảo toàn bộ 10 module chức năng theo yêu cầu của Prompt 01 và Prompt 02 hoạt động chính xác theo quy chuẩn nghiệp vụ.
2. Kiểm tra tính liên kết, tính toàn vẹn dữ liệu và khả năng tương tác mượt mà giữa Frontend thuần (HTML5/CSS3/Vanilla JS), PHP Backend MVC, MySQL RDBMS và Python FastAPI Microservice.
3. Rà soát, phát hiện và ngăn chặn các lỗ hổng bảo mật phổ biến (SQL Injection, XSS, IDOR, Broken Access Control, Malicious File Upload).
4. Xác nhận hệ thống đạt đầy đủ các tiêu chuẩn nghiệm thu trước khi bàn giao.

### 1.2 Phạm vi Kiểm thử (Scope)
- **Functional Testing:** Kiểm thử đơn vị và tính năng của từng API endpoint, validation dữ liệu đầu vào, xử lý ngoại lệ và mã phản hồi HTTP.
- **Integration Testing:** Kiểm thử tương tác giữa PHP Backend $\leftrightarrow$ MySQL, PHP Backend $\leftrightarrow$ Python AI Service, Python AI Service $\leftrightarrow$ ChromaDB Vector Store.
- **End-to-End Workflow Testing:** Kiểm thử 5 kịch bản người dùng hoàn chỉnh xuyên suốt từ đầu đến cuối:
  - *Scenario 01:* Luồng học tập của Sinh viên (Đăng nhập $\rightarrow$ Thư viện $\rightarrow$ RAG Chat $\rightarrow$ Quiz $\rightarrow$ Flashcards $\rightarrow$ Pomodoro).
  - *Scenario 02:* Luồng kiểm duyệt tài liệu công khai (Sinh viên tải lên $\rightarrow$ Đề xuất $\rightarrow$ Quản trị viên duyệt $\rightarrow$ Sinh viên khác truy cập).
  - *Scenario 03:* Luồng năng suất và lộ trình AI (Đặt mục tiêu $\rightarrow$ Lập 4 cột mốc $\rightarrow$ Tạo task $\rightarrow$ Đánh dấu hoàn thành $\rightarrow$ Tính tiến độ).
  - *Scenario 04:* Luồng tích hợp bên ngoài (Trạng thái $\rightarrow$ Đồng bộ Google Calendar 2 chiều $\rightarrow$ Mã xác thực Telegram $\rightarrow$ Ngắt kết nối $\rightarrow$ Notification Center).
  - *Scenario 05:* Luồng quản trị và kiểm soát bảo mật (Thống kê hệ thống $\rightarrow$ Khóa/Mở tài khoản $\rightarrow$ Chặn sinh viên truy cập Admin API $\rightarrow$ Audit logs).
- **Security Testing:** Kiểm thử phân quyền vai trò (RBAC), kiểm thử bảo mật tải lên tệp tin, kiểm thử chống leo thang đặc quyền (IDOR), kiểm tra câu lệnh chuẩn bị chống SQLi.
- **Regression Testing:** Kiểm thử hồi quy tự động nhằm đảm bảo các bản sửa lỗi không làm ảnh hưởng đến các chức năng đã ổn định.

---

## 2. Môi trường và Công cụ Kiểm thử

| Thành phần | Thông số Kỹ thuật & Phiên bản |
| :--- | :--- |
| **Hệ điều hành** | Microsoft Windows 10/11 x64 |
| **Web Server** | PHP 8.1.25 Built-in Web Server (`http://127.0.0.1:8088`) |
| **Cơ sở dữ liệu** | MariaDB 10.4.32 / MySQL 8.0 Protocol (`127.0.0.1:3306`, DB: `studymate_db`) |
| **AI Microservice** | Python 3.11.9, FastAPI 0.110+, Uvicorn 0.28+, ChromaDB 0.4.24 (`http://127.0.0.1:8000`) |
| **Trình duyệt kiểm thử**| Google Chrome / Microsoft Edge (Engine Chromium hiện đại) |
| **Công cụ kiểm thử** | PHP CLI Test Runner, PowerShell cURL, Postman / REST Client |
| **Tài khoản kiểm thử** | Admin: `admin@studymate.ai`<br>Student 1: `student@studymate.ai`<br>Student 2: `hoa.le@example.edu.vn`<br>Mật khẩu dùng chung: `StudyMate@2026` |

---

## 3. Tiêu chí Bắt đầu và Kết thúc Kiểm thử

### 3.1 Tiêu chí Bắt đầu (Entry Criteria)
- Cơ sở dữ liệu `studymate_db` đã được nạp schema 33 bảng và dữ liệu mẫu (seed data).
- Cả hai dịch vụ PHP Backend (cổng 8088) và Python AI Service (cổng 8000) đều đang chạy và trả về HTTP 200 tại các endpoint `/api/v1/health` và `/internal/v1/health`.
- Môi trường cấu hình `.env` đã được thiết lập đầy đủ.

### 3.2 Tiêu chí Kết thúc (Exit Criteria)
- 100% các Test Case trong kịch bản End-to-End và Security đạt trạng thái **PASS**.
- Không còn bất kỳ lỗi nghiêm trọng (Critical/High Severity) nào chưa được xử lý.
- Tài liệu kiểm thử, báo cáo lỗi và hướng dẫn cài đặt được cập nhật đầy đủ và chính xác.
