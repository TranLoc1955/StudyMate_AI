# HƯỚNG DẪN THIẾT LẬP VÀ TRIỂN KHAI CLOUD MYSQL
## (CLOUD DATABASE DEPLOYMENT GUIDE)
### Dự án: StudyMate AI – *Your Personal Intelligent Learning Workspace*

---

## 1. Tại sao Không thể Dùng MySQL Localhost (XAMPP)?

- Khi website được triển khai lên Vercel (`https://your-domain.vercel.app`), các máy chủ của Vercel nằm trên Internet và **hoàn toàn không thể kết nối tới địa chỉ `127.0.0.1` hay `localhost` trên máy tính cá nhân của bạn**.
- Do đó, bắt buộc phải sử dụng một dịch vụ **Cloud MySQL** có địa chỉ Host công khai, mở cổng kết nối Internet và lưu trữ dữ liệu vĩnh viễn (Persistent Storage).

---

## 2. Các Nhà cung cấp Cloud MySQL Phù hợp & Miễn phí

| Nhà Cung Cấp | Gói Miễn Phí / Dùng Thử | Ưu Điểm Nổi Bật | Khuyến Nghị |
| :--- | :--- | :--- | :---: |
| **TiDB Cloud Serverless** | **Miễn phí 5 GB vĩnh viễn** | Tương thích 100% MySQL 8.0, tự động scale, kết nối SSL mã hóa, giao diện Web SQL Editor rất dễ dùng. | ⭐ **KHUYẾN NGHỊ SỐ 1** |
| **Aiven for MySQL** | Miễn phí 1 tháng / Free trial | Quản trị chuẩn enterprise, backup tự động, uptime 99.9%. | Khuyến nghị số 2 |
| **Railway** | Tặng $5 credit mỗi tháng | Khởi tạo MySQL chỉ trong 30 giây, kết nối trực tiếp. | Khuyến nghị số 3 |

---

## 3. Hướng dẫn Từng Bước với TiDB Cloud Serverless (Khuyên Dùng)

### Bước 1: Tạo Tài khoản và Khởi tạo Cluster
1. Truy cập [https://tidbcloud.com/](https://tidbcloud.com/) và đăng ký tài khoản miễn phí (bằng GitHub hoặc Google).
2. Tại trang quản trị, chọn **Create Cluster** $\rightarrow$ Chọn **Serverless (Free)**.
3. Chọn khu vực (Region) gần nhất: **Singapore (ap-southeast-1)** để có tốc độ truy vấn nhanh nhất từ Việt Nam.
4. Bấm **Create**. Cluster sẽ được khởi tạo trong khoảng 20 giây.

### Bước 2: Lấy Thông tin Kết nối (Connection Parameters)
1. Bấm vào nút **Connect** ở góc trên bên phải.
2. Tại mục *Connect with*, chọn **General** hoặc **MySQL CLI**.
3. Hệ thống sẽ hiển thị các thông số:
   - **Host:** Ví dụ: `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`
   - **Port:** `4000`
   - **User:** Ví dụ: `2wXXXXX.root`
   - **Password:** Mật khẩu do bạn tạo hoặc hệ thống tự sinh.
   - **Database:** `test` (chúng ta sẽ tạo `studymate_db`).

### Bước 3: Tạo Database & Import Schema 33 Bảng
Bạn có thể thao tác ngay trên trình duyệt mà không cần cài thêm phần mềm:
1. Trong TiDB Cloud Console, chọn tab **Chat2Query** hoặc **SQL Editor**.
2. Chạy lệnh tạo database:
   ```sql
   CREATE DATABASE studymate_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE studymate_db;
   ```
3. Mở file [`database/schema.sql`](file:///l:/SE445/WebStudy/database/schema.sql) trên máy tính của bạn, copy toàn bộ nội dung (33 bảng) và dán vào SQL Editor $\rightarrow$ Bấm **Run**.
4. Mở file [`database/seed.sql`](file:///l:/SE445/WebStudy/database/seed.sql), copy toàn bộ nội dung dữ liệu mẫu và dán vào SQL Editor $\rightarrow$ Bấm **Run**.

### Bước 4: Kiểm tra Dữ liệu Sau khi Import
Chạy truy vấn kiểm tra trong SQL Editor:
```sql
USE studymate_db;
SELECT COUNT(*) AS total_tables FROM information_schema.tables WHERE table_schema = 'studymate_db';
SELECT email, full_name, status FROM users;
```
- Kết quả `total_tables` phải là **33**.
- Bảng `users` phải có sẵn tài khoản `admin@studymate.ai` và `student@studymate.ai`.

---

## 4. Kiểm tra Kết nối từ Môi trường Local trước khi đưa lên Vercel

Để đảm bảo thông tin kết nối chính xác 100%, bạn có thể tạm thời điền các thông tin Cloud MySQL vào file `.env` trên máy tính và chạy lệnh kiểm thử:
```powershell
php tests/test_phase1.php
```
Nếu màn hình thông báo:
```
✓ Database Connection: SUCCESS
✓ Users count in database: 5
```
thì cơ sở dữ liệu Cloud MySQL của bạn đã sẵn sàng 100% để cấu hình vào Vercel!
