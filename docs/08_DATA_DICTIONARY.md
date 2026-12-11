# 08. TỪ ĐIỂN DỮ LIỆU TOÀN DIỆN (DATA DICTIONARY)
## Dự án: StudyMate AI

Tài liệu này định nghĩa chi tiết thuộc tính của toàn bộ **33 bảng** trong cơ sở dữ liệu quan hệ MySQL 8.0+.

---

### Bảng 1: `roles`
*Định nghĩa các nhóm quyền người dùng.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | TINYINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính tự tăng |
| `code` | VARCHAR(30) | NO | - | UK | - | Mã vai trò duy nhất: `'admin'`, `'student'` |
| `name` | VARCHAR(50) | NO | - | - | - | Tên hiển thị (Quản trị viên, Sinh viên) |
| `description` | VARCHAR(255) | YES | NULL | - | - | Mô tả quyền hạn của vai trò |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm tạo bản ghi |

---

### Bảng 2: `users`
*Tài khoản định danh chính của hệ thống.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính duy nhất của người dùng |
| `role_id` | TINYINT UNSIGNED | NO | - | FK, IDX | `roles(id)` | Quyền của tài khoản |
| `email` | VARCHAR(191) | NO | - | UK | - | Địa chỉ email đăng nhập |
| `password_hash` | VARCHAR(255) | YES | NULL | - | - | Mật khẩu mã hóa bcrypt (cost 12) |
| `full_name` | VARCHAR(100) | NO | - | - | - | Họ và tên đầy đủ |
| `avatar_url` | VARCHAR(500) | YES | NULL | - | - | Đường dẫn ảnh đại diện |
| `auth_provider` | ENUM('local', 'google') | NO | 'local' | - | - | Hình thức xác thực |
| `provider_id` | VARCHAR(191) | YES | NULL | UK | - | Định danh Google Sub ID |
| `status` | ENUM('active', 'inactive', 'banned', 'pending_verification') | NO | 'pending_verification' | IDX | - | Trạng thái hoạt động |
| `email_verified_at` | TIMESTAMP | YES | NULL | - | - | Thời điểm xác minh email |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm đăng ký |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Thời điểm cập nhật cuối |
| `deleted_at` | TIMESTAMP | YES | NULL | - | - | Soft delete |

---

### Bảng 3: `user_profiles`
*Thông tin hồ sơ và định hướng học tập cá nhân (1-1 với users).*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, UK | `users(id)` ON DELETE CASCADE | Khóa ngoại duy nhất liên kết với user |
| `university_name` | VARCHAR(150) | YES | NULL | - | - | Tên trường đại học đang theo học |
| `major_id` | INT UNSIGNED | YES | NULL | FK, IDX | `academic_majors(id)` | Chuyên ngành học |
| `student_code` | VARCHAR(50) | YES | NULL | - | - | Mã số sinh viên (MSSV) |
| `academic_year` | VARCHAR(20) | YES | NULL | - | - | Khóa học (K20, 2021-2025...) |
| `bio` | TEXT | YES | NULL | - | - | Tiểu sử ngắn |
| `daily_study_goal_minutes` | INT UNSIGNED | NO | 60 | - | - | Mục tiêu học tập mỗi ngày (phút) |
| `preferred_learning_mode` | ENUM('general', 'document', 'exercise_tutor') | NO | 'document' | - | - | Chế độ học mặc định |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm tạo |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Thời điểm cập nhật |

---

### Bảng 4: `user_tokens`
*Lưu trữ token đăng nhập, làm mới và khôi phục mật khẩu.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Người dùng sở hữu token |
| `token_type` | ENUM('refresh_token', 'reset_password', 'email_verification') | NO | - | IDX | - | Mục đích sử dụng của token |
| `token_hash` | VARCHAR(128) | NO | - | IDX | - | Mã băm SHA-256 của chuỗi token ngẫu nhiên |
| `expires_at` | DATETIME | NO | - | - | - | Thời điểm hết hiệu lực |
| `is_revoked` | TINYINT(1) | NO | 0 | - | - | 1 = Đã bị thu hồi / vô hiệu |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm cấp token |

---

### Bảng 5: `academic_majors`
*Danh mục các chuyên ngành đại học.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | INT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính |
| `code` | VARCHAR(50) | NO | - | UK | - | Mã ngành (CS, SE, BA, ...) |
| `name` | VARCHAR(150) | NO | - | - | - | Tên ngành học |
| `description` | TEXT | YES | NULL | - | - | Giới thiệu chuyên ngành |
| `is_active` | TINYINT(1) | NO | 1 | - | - | 1 = Đang mở, 0 = Ẩn |
| `created_by` | BIGINT UNSIGNED | YES | NULL | FK | `users(id)` | Admin khởi tạo |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Ngày tạo |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Ngày cập nhật |

---

### Bảng 6: `courses`
*Danh mục môn học trực thuộc ngành.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | INT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính môn học |
| `major_id` | INT UNSIGNED | NO | - | FK, IDX | `academic_majors(id)` ON DELETE CASCADE | Ngành học trực thuộc |
| `code` | VARCHAR(50) | NO | - | IDX | - | Mã môn học (CS102, SE301) |
| `name` | VARCHAR(150) | NO | - | - | - | Tên đầy đủ môn học |
| `description` | TEXT | YES | NULL | - | - | Tóm tắt đề cương môn học |
| `semester_order` | TINYINT UNSIGNED | YES | NULL | - | - | Học kỳ đề xuất (1 đến 10) |
| `is_active` | TINYINT(1) | NO | 1 | - | - | 1 = Khả dụng |
| `created_by` | BIGINT UNSIGNED | YES | NULL | FK | `users(id)` | Admin tạo |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm tạo |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Thời điểm cập nhật |

---

### Bảng 7: `chapters`
*Danh mục chương mục trong môn học.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | INT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính chương |
| `course_id` | INT UNSIGNED | NO | - | FK, IDX | `courses(id)` ON DELETE CASCADE | Môn học trực thuộc |
| `chapter_number` | SMALLINT UNSIGNED | NO | - | IDX | - | Số thứ tự chương (1, 2, 3...) |
| `title` | VARCHAR(200) | NO | - | - | - | Tựa đề chương |
| `description` | TEXT | YES | NULL | - | - | Trọng tâm kiến thức chương |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm tạo |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Thời điểm cập nhật |

---

### Bảng 8: `documents`
*Tài liệu học tập cá nhân và công khai.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính tài liệu |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` | Sinh viên hoặc Admin tải lên |
| `chapter_id` | INT UNSIGNED | YES | NULL | FK, IDX | `chapters(id)` ON DELETE SET NULL | Chương học liên kết |
| `title` | VARCHAR(255) | NO | - | - | - | Tên hiển thị tài liệu |
| `description` | TEXT | YES | NULL | - | - | Giới thiệu ngắn về tài liệu |
| `file_path` | VARCHAR(500) | NO | - | - | - | Đường dẫn file trên ổ đĩa server |
| `file_name` | VARCHAR(255) | NO | - | - | - | Tên file gốc ban đầu |
| `file_type` | VARCHAR(20) | NO | - | - | - | pdf, docx, pptx, txt, jpg, jpeg, png |
| `mime_type` | VARCHAR(100) | NO | - | - | - | MIME type chuẩn |
| `file_size_bytes` | BIGINT UNSIGNED | NO | - | - | - | Kích thước file (bytes) |
| `total_pages` | INT UNSIGNED | YES | NULL | - | - | Số trang (nếu có) |
| `visibility` | ENUM('private', 'public_pending', 'public_approved', 'public_rejected') | NO | 'private' | IDX | - | Trạng thái quyền xem & kiểm duyệt |
| `rejection_reason` | TEXT | YES | NULL | - | - | Lý do từ chối nếu bị Admin reject |
| `reviewed_by` | BIGINT UNSIGNED | YES | NULL | FK | `users(id)` | Admin thực hiện duyệt |
| `reviewed_at` | DATETIME | YES | NULL | - | - | Thời điểm phê duyệt/từ chối |
| `processing_status` | ENUM('pending', 'parsing', 'chunking', 'embedding', 'completed', 'failed') | NO | 'pending' | IDX | - | Trạng thái xử lý vector AI |
| `processing_error` | TEXT | YES | NULL | - | - | Chi tiết thông báo lỗi nếu thất bại |
| `is_archived` | TINYINT(1) | NO | 0 | - | - | 1 = Đã lưu trữ |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Ngày tải lên |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Ngày cập nhật |
| `deleted_at` | TIMESTAMP | YES | NULL | - | - | Soft delete |

---

### Bảng 9: `document_chunks`
*Metadata của các đoạn văn bản phục vụ RAG và liên kết ChromaDB.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính của đoạn |
| `document_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `documents(id)` ON DELETE CASCADE | Thuộc tài liệu nào |
| `chunk_index` | INT UNSIGNED | NO | - | - | - | Vị trí thứ tự đoạn trong file |
| `page_number` | INT UNSIGNED | YES | NULL | IDX | - | Số trang chứa đoạn văn này |
| `chunk_text` | MEDIUMTEXT | NO | - | - | - | Nội dung văn bản trích đoạn |
| `token_count` | INT UNSIGNED | NO | - | - | - | Số token của đoạn văn |
| `chroma_id` | VARCHAR(64) | NO | - | UK | - | UUID khóa bản ghi trong ChromaDB |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm tạo chunk |

---

### Bảng 10: `document_processing_jobs`
*Hàng đợi giám sát tiến trình xử lý văn bản và embedding.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính |
| `document_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `documents(id)` ON DELETE CASCADE | Tài liệu đang xử lý |
| `job_type` | ENUM('parse_text', 'generate_embeddings', 'reindex') | NO | - | IDX | - | Loại tác vụ |
| `status` | ENUM('queued', 'processing', 'completed', 'failed') | NO | 'queued' | IDX | - | Trạng thái hàng đợi |
| `attempts` | TINYINT UNSIGNED | NO | 0 | - | - | Số lần đã retry |
| `payload` | JSON | YES | NULL | - | - | Tham số cấu hình gửi kèm |
| `error_message` | TEXT | YES | NULL | - | - | Nhật ký lỗi khi fail |
| `started_at` | DATETIME | YES | NULL | - | - | Thời điểm bắt đầu chạy |
| `finished_at` | DATETIME | YES | NULL | - | - | Thời điểm kết thúc |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm tạo job |

---

### Bảng 11: `conversations`
*Các phiên hội thoại hỏi đáp với trợ lý AI.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính cuộc trò chuyện |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Chủ sở hữu phiên chat |
| `title` | VARCHAR(255) | NO | 'Cuộc trò chuyện mới' | - | - | Tiêu đề cuộc hội thoại |
| `learning_mode` | ENUM('general', 'document', 'exercise_tutor') | NO | 'document' | - | - | Chế độ học tập của phiên |
| `document_id` | BIGINT UNSIGNED | YES | NULL | FK, IDX | `documents(id)` ON DELETE SET NULL | Tài liệu gán ngữ cảnh (nếu có) |
| `course_id` | INT UNSIGNED | YES | NULL | FK | `courses(id)` ON DELETE SET NULL | Môn học ngữ cảnh (nếu có) |
| `is_pinned` | TINYINT(1) | NO | 0 | - | - | 1 = Ghim lên đầu |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm bắt đầu |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | IDX | - | Thời điểm có tin nhắn mới |
| `deleted_at` | TIMESTAMP | YES | NULL | - | - | Soft delete |

---

### Bảng 12: `conversation_messages`
*Chi tiết các tin nhắn trong cuộc trò chuyện kèm thẻ trích dẫn RAG.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính tin nhắn |
| `conversation_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `conversations(id)` ON DELETE CASCADE | Cuộc hội thoại trực thuộc |
| `sender_type` | ENUM('user', 'assistant', 'system') | NO | - | - | - | Vai trò gửi tin nhắn |
| `content` | MEDIUMTEXT | NO | - | - | - | Nội dung văn bản (Markdown) |
| `is_document_based`| TINYINT(1) | NO | 0 | - | - | 1 = Căn cứ từ tài liệu RAG |
| `citations` | JSON | YES | NULL | - | - | Mảng trích dẫn (doc, page, chunk) |
| `token_usage` | INT UNSIGNED | NO | 0 | - | - | Số token tiêu thụ |
| `feedback_rating` | ENUM('none', 'like', 'dislike') | NO | 'none' | - | - | Phản hồi của người dùng |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | IDX | - | Thời điểm gửi |

---

### Bảng 13: `quizzes`
*Bộ đề thi trắc nghiệm học tập.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính bộ quiz |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Người tạo bài quiz |
| `title` | VARCHAR(255) | NO | - | - | - | Tên bài trắc nghiệm |
| `description` | TEXT | YES | NULL | - | - | Giới thiệu nội dung ôn tập |
| `source_type` | ENUM('document', 'topic', 'manual') | NO | 'document' | - | - | Nguồn tạo đề |
| `source_document_id`| BIGINT UNSIGNED | YES | NULL | FK, IDX | `documents(id)` ON DELETE SET NULL | Tài liệu nguồn sinh quiz |
| `course_id` | INT UNSIGNED | YES | NULL | FK | `courses(id)` ON DELETE SET NULL | Môn học liên kết |
| `chapter_id` | INT UNSIGNED | YES | NULL | FK | `chapters(id)` ON DELETE SET NULL | Chương học liên kết |
| `difficulty_level` | ENUM('easy', 'medium', 'hard', 'mixed') | NO | 'mixed' | - | - | Độ khó bài thi |
| `total_questions` | SMALLINT UNSIGNED | NO | 10 | - | - | Số lượng câu hỏi |
| `duration_minutes` | SMALLINT UNSIGNED | NO | 15 | - | - | Thời gian làm bài (0 = không giới hạn) |
| `is_public` | TINYINT(1) | NO | 0 | - | - | 1 = Cho phép sinh viên khác làm |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Ngày tạo |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Ngày sửa |
| `deleted_at` | TIMESTAMP | YES | NULL | - | - | Soft delete |

---

### Bảng 14: `quiz_questions`
*Danh sách các câu hỏi trong bộ đề trắc nghiệm.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính câu hỏi |
| `quiz_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `quizzes(id)` ON DELETE CASCADE | Bộ đề trắc nghiệm trực thuộc |
| `question_order` | SMALLINT UNSIGNED | NO | 1 | IDX | - | Thứ tự hiển thị câu hỏi |
| `question_text` | TEXT | NO | - | - | - | Nội dung câu hỏi |
| `options` | JSON | NO | - | - | - | Mảng 4 phương án A/B/C/D |
| `correct_option` | VARCHAR(10) | NO | - | - | - | Đáp án đúng ("A", "B", "C", "D") |
| `explanation` | TEXT | NO | - | - | - | Lời giải thích chi tiết |
| `topic_tag` | VARCHAR(100) | YES | NULL | IDX | - | Thẻ phân loại kiến thức |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm tạo |

---

### Bảng 15: `quiz_attempts`
*Lịch sử các lượt sinh viên thực hiện bài trắc nghiệm.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính lượt làm bài |
| `quiz_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `quizzes(id)` ON DELETE CASCADE | Bộ đề được thi |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Thí sinh |
| `score` | DECIMAL(5,2) | NO | 0.00 | - | - | Điểm số đạt được (thang 100) |
| `total_correct` | SMALLINT UNSIGNED | NO | 0 | - | - | Số câu làm đúng |
| `total_questions` | SMALLINT UNSIGNED | NO | - | - | - | Tổng số câu hỏi |
| `time_spent_seconds`| INT UNSIGNED | NO | 0 | - | - | Tổng thời gian làm bài (giây) |
| `completed_at` | DATETIME | NO | - | - | - | Thời điểm nộp bài |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm bắt đầu thi |

---

### Bảng 16: `quiz_attempt_answers`
*Chi tiết các câu trả lời cụ thể trong từng lượt thi.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính |
| `attempt_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `quiz_attempts(id)` ON DELETE CASCADE | Lượt thi |
| `question_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `quiz_questions(id)` ON DELETE CASCADE | Câu hỏi được trả lời |
| `selected_option`| VARCHAR(10) | YES | NULL | - | - | Lựa chọn sinh viên đánh dấu |
| `is_correct` | TINYINT(1) | NO | 0 | - | - | 1 = Trả lời chính xác, 0 = Sai |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm ghi nhận |

---

### Bảng 17: `flashcard_sets`
*Bộ sưu tập các thẻ ghi nhớ ôn tập.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính bộ flashcard |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Người tạo |
| `title` | VARCHAR(255) | NO | - | - | - | Tiêu đề bộ thẻ |
| `description` | TEXT | YES | NULL | - | - | Mô tả ngắn |
| `course_id` | INT UNSIGNED | YES | NULL | FK | `courses(id)` ON DELETE SET NULL | Môn học liên kết |
| `document_id` | BIGINT UNSIGNED | YES | NULL | FK | `documents(id)` ON DELETE SET NULL | Tài liệu nguồn sinh thẻ |
| `total_cards` | INT UNSIGNED | NO | 0 | - | - | Tổng số thẻ trong bộ |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Ngày tạo |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Ngày cập nhật |
| `deleted_at` | TIMESTAMP | YES | NULL | - | - | Soft delete |

---

### Bảng 18: `flashcards`
*Chi tiết từng thẻ ghi nhớ và tham số thuật toán lặp lại ngắt quãng (SM-2).*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính thẻ |
| `set_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `flashcard_sets(id)` ON DELETE CASCADE | Bộ thẻ trực thuộc |
| `front_text` | TEXT | NO | - | - | - | Mặt trước (Thuật ngữ/Câu hỏi) |
| `back_text` | TEXT | NO | - | - | - | Mặt sau (Định nghĩa/Đáp án) |
| `hint` | TEXT | YES | NULL | - | - | Gợi ý bổ trợ |
| `repetition_level` | SMALLINT UNSIGNED | NO | 0 | - | - | Số lần nhớ thành công liên tiếp |
| `ease_factor` | DECIMAL(4,2) | NO | 2.50 | - | - | Hệ số dễ nhớ SM-2 ($\ge 1.30$) |
| `interval_days` | INT UNSIGNED | NO | 1 | - | - | Số ngày đến phiên ôn tập kế |
| `next_review_at` | DATETIME | NO | - | IDX | - | Thời điểm cần ôn tập tiếp |
| `last_reviewed_at` | DATETIME | YES | NULL | - | - | Thời điểm ôn tập gần nhất |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm tạo |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Thời điểm cập nhật |

---

### Bảng 19: `flashcard_reviews`
*Lịch sử đánh giá từng lượt học thẻ flashcard.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính |
| `flashcard_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `flashcards(id)` ON DELETE CASCADE | Thẻ được đánh giá |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Người học |
| `rating` | ENUM('again', 'hard', 'good', 'easy') | NO | - | - | - | Mức độ nhớ sinh viên chọn |
| `reviewed_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm bấm ôn tập |

---

### Bảng 20: `study_tasks`
*Kế hoạch học tập, nhiệm vụ, bài tập, deadline và lịch thi.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính nhiệm vụ |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Chủ sở hữu nhiệm vụ |
| `course_id` | INT UNSIGNED | YES | NULL | FK, IDX | `courses(id)` ON DELETE SET NULL | Môn học gán nhãn |
| `title` | VARCHAR(255) | NO | - | - | - | Tên nhiệm vụ |
| `description` | TEXT | YES | NULL | - | - | Ghi chú chi tiết yêu cầu bài tập |
| `task_type` | ENUM('assignment', 'exam', 'reading', 'revision', 'personal') | NO | 'assignment' | - | - | Phân loại nhiệm vụ |
| `priority` | ENUM('low', 'medium', 'high', 'urgent') | NO | 'medium' | - | - | Mức độ ưu tiên |
| `status` | ENUM('todo', 'in_progress', 'completed', 'cancelled') | NO | 'todo' | IDX | - | Trạng thái thực hiện |
| `due_date` | DATETIME | YES | NULL | IDX | - | Hạn hoàn thành |
| `estimated_minutes`| INT UNSIGNED | NO | 60 | - | - | Thời lượng dự kiến (phút) |
| `completed_at` | DATETIME | YES | NULL | - | - | Thời điểm đánh dấu hoàn thành |
| `google_calendar_event_id` | VARCHAR(255) | YES | NULL | IDX | - | ID sự kiện Google Calendar |
| `sync_status` | ENUM('not_synced', 'synced', 'sync_failed') | NO | 'not_synced' | - | - | Trạng thái đồng bộ lịch |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Ngày tạo |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Ngày sửa |
| `deleted_at` | TIMESTAMP | YES | NULL | - | - | Soft delete |

---

### Bảng 21: `study_notes`
*Ghi chú học tập Markdown cá nhân riêng tư của sinh viên.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính ghi chú |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Tác giả ghi chú (riêng tư 100%) |
| `course_id` | INT UNSIGNED | YES | NULL | FK | `courses(id)` ON DELETE SET NULL | Môn học liên kết |
| `chapter_id` | INT UNSIGNED | YES | NULL | FK | `chapters(id)` ON DELETE SET NULL | Chương liên kết |
| `document_id` | BIGINT UNSIGNED | YES | NULL | FK | `documents(id)` ON DELETE SET NULL | Tài liệu tham khảo |
| `title` | VARCHAR(255) | NO | - | - | - | Tiêu đề ghi chú |
| `content_markdown`| MEDIUMTEXT | NO | - | - | - | Nội dung ghi chú (Markdown) |
| `tags` | VARCHAR(255) | YES | NULL | - | - | Danh sách từ khóa |
| `is_pinned` | TINYINT(1) | NO | 0 | - | - | 1 = Ghim lên trên |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm tạo |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | IDX | - | Thời điểm sửa |
| `deleted_at` | TIMESTAMP | YES | NULL | - | - | Soft delete |

---

### Bảng 22: `study_sessions`
*Nhật ký các phiên bấm giờ Pomodoro và thời gian học tập.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính phiên học |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Sinh viên học |
| `task_id` | BIGINT UNSIGNED | YES | NULL | FK | `study_tasks(id)` ON DELETE SET NULL | Nhiệm vụ liên kết |
| `course_id` | INT UNSIGNED | YES | NULL | FK | `courses(id)` ON DELETE SET NULL | Môn học ôn tập |
| `session_type` | ENUM('pomodoro_focus', 'short_break', 'long_break', 'free_study') | NO | - | - | - | Loại phiên |
| `duration_minutes` | SMALLINT UNSIGNED | NO | - | - | - | Thời gian thiết lập (phút) |
| `actual_minutes` | SMALLINT UNSIGNED | NO | - | - | - | Thời gian học thực tế |
| `status` | ENUM('completed', 'abandoned', 'interrupted') | NO | 'completed' | - | - | Kết quả phiên |
| `notes` | TEXT | YES | NULL | - | - | Ghi chép nhanh trong phiên |
| `started_at` | DATETIME | NO | - | IDX | - | Thời điểm bắt đầu |
| `ended_at` | DATETIME | NO | - | - | - | Thời điểm kết thúc |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm lưu bản ghi |

---

### Bảng 23: `learning_goals`
*Mục tiêu học tập định lượng của sinh viên.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính mục tiêu |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Chủ mục tiêu |
| `course_id` | INT UNSIGNED | YES | NULL | FK | `courses(id)` ON DELETE SET NULL | Môn học mục tiêu |
| `title` | VARCHAR(255) | NO | - | - | - | Tên mục tiêu |
| `target_description`| TEXT | YES | NULL | - | - | Diễn giải kết quả mong đợi |
| `target_date` | DATE | NO | - | - | - | Ngày dự kiến hoàn thành |
| `status` | ENUM('active', 'achieved', 'abandoned') | NO | 'active' | - | - | Trạng thái mục tiêu |
| `progress_percent`| DECIMAL(5,2) | NO | 0.00 | - | - | Tỷ lệ hoàn thành (0 - 100%) |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Ngày lập mục tiêu |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Ngày cập nhật |

---

### Bảng 24: `learning_roadmaps`
*Lộ trình học tập chi tiết do AI sinh ra dựa trên mục tiêu.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính lộ trình |
| `goal_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `learning_goals(id)` ON DELETE CASCADE | Mục tiêu gốc |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Sinh viên sở hữu |
| `title` | VARCHAR(255) | NO | - | - | - | Tên lộ trình |
| `overview` | TEXT | YES | NULL | - | - | Tóm tắt chiến lược học tập từ AI |
| `total_milestones`| SMALLINT UNSIGNED | NO | 0 | - | - | Tổng số cột mốc |
| `completed_milestones` | SMALLINT UNSIGNED | NO | 0 | - | - | Số cột mốc đã vượt qua |
| `ai_adjustment_notes` | TEXT | YES | NULL | - | - | Đề xuất tinh chỉnh từ AI khi trễ hạn |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Ngày sinh lộ trình |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Ngày cập nhật |

---

### Bảng 25: `roadmap_milestones`
*Các cột mốc giai đoạn cụ thể trong lộ trình AI.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính cột mốc |
| `roadmap_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `learning_roadmaps(id)` ON DELETE CASCADE | Lộ trình trực thuộc |
| `milestone_order` | SMALLINT UNSIGNED | NO | 1 | IDX | - | Thứ tự thực hiện |
| `title` | VARCHAR(255) | NO | - | - | - | Tên cột mốc (ví dụ: "Nắm vững Cây Nhị phân") |
| `description` | TEXT | YES | NULL | - | - | Chi tiết công việc cần hoàn thành |
| `recommended_duration_days` | SMALLINT UNSIGNED | NO | 7 | - | - | Số ngày đề xuất hoàn thành |
| `status` | ENUM('pending', 'in_progress', 'completed') | NO | 'pending' | - | - | Trạng thái cột mốc |
| `deadline` | DATE | YES | NULL | - | - | Hạn hoàn thành dự kiến |
| `completed_at` | DATETIME | YES | NULL | - | - | Thời điểm hoàn thành |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Ngày tạo |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Ngày cập nhật |

---

### Bảng 26: `learning_reports`
*Báo cáo phân tích năng lực và tiến độ học tập định kỳ.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính báo cáo |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Sinh viên nhận báo cáo |
| `report_period` | ENUM('weekly', 'monthly') | NO | 'weekly' | - | - | Chu kỳ báo cáo |
| `period_start` | DATE | NO | - | IDX | - | Ngày bắt đầu chu kỳ |
| `period_end` | DATE | NO | - | IDX | - | Ngày kết thúc chu kỳ |
| `total_study_minutes` | INT UNSIGNED | NO | 0 | - | - | Tổng thời gian tập trung (phút) |
| `total_quizzes_taken` | SMALLINT UNSIGNED | NO | 0 | - | - | Số bài quiz đã làm |
| `average_quiz_score` | DECIMAL(5,2) | NO | 0.00 | - | - | Điểm quiz trung bình |
| `strong_topics` | JSON | YES | NULL | - | - | Danh sách mảng các chủ đề điểm cao |
| `weak_topics` | JSON | YES | NULL | - | - | Danh sách mảng các chủ đề hay sai |
| `ai_feedback_summary` | TEXT | YES | NULL | - | - | Lời nhận xét và đánh giá từ AI |
| `ai_action_plan` | TEXT | YES | NULL | - | - | Gợi ý hành động cho chu kỳ tới |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm xuất báo cáo |

---

### Bảng 27: `google_calendar_connections`
*Lưu trữ thông tin xác thực Google Calendar OAuth 2.0.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, UK | `users(id)` ON DELETE CASCADE | Tài khoản sinh viên liên kết |
| `calendar_id` | VARCHAR(255) | NO | 'primary' | - | - | ID của Google Calendar |
| `access_token_encrypted` | TEXT | NO | - | - | - | Access Token mã hóa AES-256 |
| `refresh_token_encrypted`| TEXT | NO | - | - | - | Refresh Token mã hóa AES-256 |
| `token_expires_at` | DATETIME | NO | - | - | - | Thời điểm hết hạn Access Token |
| `sync_token` | VARCHAR(255) | YES | NULL | - | - | Token đồng bộ vi sai từ Google API |
| `is_sync_enabled` | TINYINT(1) | NO | 1 | - | - | 1 = Đang bật tự động đồng bộ |
| `last_synced_at` | DATETIME | YES | NULL | - | - | Thời điểm đồng bộ gần nhất |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Thời điểm kết nối |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Thời điểm cập nhật |

---

### Bảng 28: `telegram_connections`
*Lưu trữ định danh người dùng qua Telegram Bot.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, UK | `users(id)` ON DELETE CASCADE | Tài khoản sinh viên liên kết |
| `telegram_chat_id` | BIGINT | NO | - | UK | - | Chat ID định danh Telegram |
| `telegram_username`| VARCHAR(100) | YES | NULL | - | - | Tên tài khoản Telegram (@username) |
| `verification_code`| VARCHAR(32) | YES | NULL | - | - | Mã số OTP kích hoạt liên kết |
| `is_verified` | TINYINT(1) | NO | 0 | - | - | 1 = Đã xác thực thành công |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Ngày tạo mã |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Ngày cập nhật |

---

### Bảng 29: `notification_preferences`
*Tùy chọn cấu hình kênh nhận thông báo của người dùng.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, UK | `users(id)` ON DELETE CASCADE | Người dùng thiết lập |
| `web_enabled` | TINYINT(1) | NO | 1 | - | - | 1 = Nhận thông báo trên Web |
| `email_enabled` | TINYINT(1) | NO | 1 | - | - | 1 = Nhận thông báo qua Email |
| `telegram_enabled` | TINYINT(1) | NO | 0 | - | - | 1 = Nhận tin qua Telegram |
| `notify_task_due` | TINYINT(1) | NO | 1 | - | - | Báo khi nhiệm vụ/deadline sắp đến hạn |
| `notify_pomodoro` | TINYINT(1) | NO | 1 | - | - | Báo khi hết giờ Pomodoro |
| `notify_doc_approved`| TINYINT(1) | NO | 1 | - | - | Báo khi tài liệu được duyệt/từ chối |
| `notify_weekly_report`| TINYINT(1) | NO | 1 | - | - | Báo khi có báo cáo tuần mới |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | - | - | Ngày tạo |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Ngày sửa |

---

### Bảng 30: `notifications`
*Hộp thư thông báo nội bộ trong hệ thống Web.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính thông báo |
| `user_id` | BIGINT UNSIGNED | NO | - | FK, IDX | `users(id)` ON DELETE CASCADE | Người nhận |
| `title` | VARCHAR(255) | NO | - | - | - | Tiêu đề thông báo |
| `message` | TEXT | NO | - | - | - | Nội dung chi tiết |
| `type` | ENUM('system', 'task_reminder', 'quiz_result', 'document_status', 'ai_recommendation', 'security') | NO | - | - | - | Loại thông báo |
| `channel` | ENUM('web', 'email', 'telegram', 'all') | NO | 'web' | - | - | Kênh đã gửi |
| `data_payload` | JSON | YES | NULL | - | - | Dữ liệu liên kết điều hướng |
| `is_read` | TINYINT(1) | NO | 0 | IDX | - | 0 = Chưa đọc, 1 = Đã đọc |
| `read_at` | DATETIME | YES | NULL | - | - | Thời điểm mở xem |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | IDX | - | Thời điểm phát sinh thông báo |

---

### Bảng 31: `ai_usage_logs`
*Giám sát lưu lượng sử dụng token và chi phí các mô hình AI.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính nhật ký |
| `user_id` | BIGINT UNSIGNED | YES | NULL | FK, IDX | `users(id)` ON DELETE SET NULL | Người dùng thực hiện (NULL nếu là Guest) |
| `feature_name` | ENUM('chat_general', 'chat_document', 'chat_exercise', 'quiz_gen', 'flashcard_gen', 'doc_summarize', 'roadmap_gen', 'public_demo') | NO | - | IDX | - | Tính năng gọi AI |
| `provider` | VARCHAR(50) | NO | 'gemini' | - | - | Tên nhà cung cấp (gemini, openai) |
| `model_name` | VARCHAR(100) | NO | 'gemini-1.5-flash' | - | - | Tên model cụ thể |
| `prompt_tokens` | INT UNSIGNED | NO | 0 | - | - | Số token đầu vào |
| `completion_tokens`| INT UNSIGNED | NO | 0 | - | - | Số token mô hình sinh ra |
| `total_tokens` | INT UNSIGNED | NO | 0 | - | - | Tổng lượng token |
| `latency_ms` | INT UNSIGNED | NO | 0 | - | - | Thời gian phản hồi API (ms) |
| `status` | ENUM('success', 'failed') | NO | 'success' | - | - | Kết quả cuộc gọi |
| `error_message` | TEXT | YES | NULL | - | - | Chi tiết lỗi nếu cuộc gọi thất bại |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | IDX | - | Thời điểm phát sinh lệnh gọi |

---

### Bảng 32: `system_logs`
*Nhật ký kiểm toán an ninh và truy vết thao tác hệ thống (Audit Trail).*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính nhật ký kiểm toán |
| `user_id` | BIGINT UNSIGNED | YES | NULL | FK, IDX | `users(id)` ON DELETE SET NULL | Người thực hiện thao tác |
| `action` | VARCHAR(100) | NO | - | IDX | - | Tên hành động (LOGIN_SUCCESS, DOC_APPROVE...) |
| `ip_address` | VARCHAR(45) | NO | - | - | - | Địa chỉ IP (hỗ trợ cả IPv4 và IPv6) |
| `user_agent` | VARCHAR(255) | YES | NULL | - | - | Trình duyệt / Thiết bị gửi yêu cầu |
| `details` | JSON | YES | NULL | - | - | Dữ liệu ngữ cảnh thao tác JSON |
| `created_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP | IDX | - | Thời điểm ghi nhận |

---

### Bảng 33: `system_settings`
*Các biến cấu hình động toàn hệ thống do Quản trị viên quản lý.*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa | Tham chiếu | Diễn giải nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | INT UNSIGNED | NO | AUTO_INCREMENT | PK | - | Khóa chính thiết lập |
| `setting_key` | VARCHAR(100) | NO | - | UK | - | Mã thiết lập duy nhất |
| `setting_value` | TEXT | NO | - | - | - | Giá trị cấu hình |
| `description` | VARCHAR(255) | YES | NULL | - | - | Diễn giải ý nghĩa thiết lập |
| `updated_by` | BIGINT UNSIGNED | YES | NULL | FK | `users(id)` ON DELETE SET NULL | Admin chỉnh sửa gần nhất |
| `updated_at` | TIMESTAMP | NO | CURRENT_TIMESTAMP ON UPDATE | - | - | Thời điểm cập nhật |
