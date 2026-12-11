# 06. THIẾT KẾ CƠ SỞ DỮ LIỆU CHI TIẾT (DATABASE DESIGN)
## Dự án: StudyMate AI
**Hệ quản trị CSDL:** MySQL 8.0+ (InnoDB Engine, utf8mb4_unicode_ci) & ChromaDB (Vector Store)

---

## 1. Nguyên tắc & Triết lý Thiết kế CSDL

1. **Chuẩn hóa dữ liệu (Normalization):** Đạt chuẩn 3NF (Third Normal Form) đối với các bảng nghiệp vụ giao dịch, tránh trùng lặp dữ liệu, đảm bảo tính toàn vẹn tham chiếu.
2. **Tối ưu hóa Truy vấn & Hiệu năng (Indexing Strategy):**
   - Mọi bảng đều có khóa chính đơn `BIGINT UNSIGNED AUTO_INCREMENT` (hoặc `INT UNSIGNED`).
   - Đánh chỉ mục (Index) trên tất cả các khóa ngoại (`FOREIGN KEY`).
   - Đánh chỉ mục hỗn hợp (Composite Index) trên các cột thường xuyên xuất hiện đồng thời trong mệnh đề `WHERE` và `ORDER BY` (ví dụ: `(user_id, status)`, `(document_id, chunk_index)`).
   - Đánh chỉ mục duy nhất (`UNIQUE`) để đảm bảo không trùng lặp các thuộc tính định danh (ví dụ: `email`, `(user_id, google_calendar_event_id)`).
3. **Phân tách RAG & Vector Storage:**
   - **MySQL** lưu trữ toàn bộ thông tin nghiệp vụ, văn bản gốc đã cắt nhỏ (`chunk_text`), số trang (`page_number`), số token (`token_count`), và định danh vector tương ứng (`chroma_id`).
   - **ChromaDB** chỉ lưu trữ mảng vector thực (768 chiều từ Gemini) và metadata tối thiểu để thực hiện thuật toán tìm kiếm lân cận gần nhất (Approximate Nearest Neighbors - ANN với Cosine Distance).
4. **Cô lập Dữ liệu & Quyền riêng tư (Multi-tenant Privacy by Design):**
   - Mọi bảng dữ liệu cá nhân (`documents`, `conversations`, `quizzes`, `study_notes`, `study_tasks`, `learning_goals`) đều sở hữu khóa ngoại `user_id`.
   - Admin không có quyền mặc định truy xuất ghi chú hay tin nhắn riêng tư.
   - Tài liệu dùng chung phải có `visibility = 'public_approved'`.
5. **Bảo mật Dữ liệu nhạy cảm (Security at Rest):**
   - Không lưu mật khẩu thô; chỉ lưu `password_hash` (`bcrypt`).
   - Token Google Calendar OAuth (`access_token_encrypted`, `refresh_token_encrypted`) được mã hóa AES-256 trước khi lưu.
   - Không lưu API Key chung của bên thứ ba trong CSDL mà quản lý qua file môi trường `.env`.

---

## 2. Phân loại Nhóm Bảng CSDL (Table Categorization)

Hệ thống gồm **33 bảng** được tổ chức thành 8 phân hệ dữ liệu:

```
[ StudyMate AI Database Schema ]
  ├── 1. Định danh & Người dùng (Identity & Access)
  │    ├── roles
  │    ├── users
  │    ├── user_profiles
  │    └── user_tokens
  ├── 2. Cấu trúc Tri thức Hàn lâm (Academic Taxonomy)
  │    ├── academic_majors
  │    ├── courses
  │    └── chapters
  ├── 3. Thư viện Tài liệu & Xử lý RAG (Knowledge & RAG Chunks)
  │    ├── documents
  │    ├── document_chunks
  │    └── document_processing_jobs
  ├── 4. Trợ lý Học tập AI (Conversations & Citations)
  │    ├── conversations
  │    └── conversation_messages
  ├── 5. Đánh giá & Ôn tập (Quizzes & Flashcards)
  │    ├── quizzes
  │    ├── quiz_questions
  │    ├── quiz_attempts
  │    ├── quiz_attempt_answers
  │    ├── flashcard_sets
  │    ├── flashcards
  │    └── flashcard_reviews
  ├── 6. Năng suất & Cá nhân hóa (Productivity & Roadmaps)
  │    ├── study_tasks
  │    ├── study_notes
  │    ├── study_sessions
  │    ├── learning_goals
  │    ├── learning_roadmaps
  │    ├── roadmap_milestones
  │    └── learning_reports
  ├── 7. Tích hợp & Thông báo (Integrations & Notifications)
  │    ├── google_calendar_connections
  │    ├── telegram_connections
  │    ├── notification_preferences
  │    └── notifications
  └── 8. Quản trị & Giám sát Hệ thống (Governance & Audit)
       ├── ai_usage_logs
       ├── system_logs
       └── system_settings
```

---

## 3. Đặc tả Chi tiết Từng Bảng CSDL

---

### Phân hệ 1: Định danh & Người dùng (Identity & Access)

#### 1. Bảng `roles`
- **Mục đích:** Định nghĩa các vai trò trong hệ thống (RBAC).
- **Cấu trúc:**
  - `id`: TINYINT UNSIGNED AUTO_INCREMENT | PK
  - `code`: VARCHAR(30) NOT NULL UNIQUE | Mã vai trò: `'admin'`, `'student'`
  - `name`: VARCHAR(50) NOT NULL | Tên hiển thị (Quản trị viên, Sinh viên)
  - `description`: VARCHAR(255) NULL
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP

#### 2. Bảng `users`
- **Mục đích:** Lưu thông tin tài khoản đăng nhập chính của người dùng.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `role_id`: TINYINT UNSIGNED NOT NULL | FK $\rightarrow$ `roles(id)`
  - `email`: VARCHAR(191) NOT NULL UNIQUE | Email đăng nhập
  - `password_hash`: VARCHAR(255) NULL | Mật khẩu băm bcrypt (null nếu dùng Google OAuth thuần)
  - `full_name`: VARCHAR(100) NOT NULL | Họ và tên sinh viên / admin
  - `avatar_url`: VARCHAR(500) NULL | Đường dẫn ảnh đại diện
  - `auth_provider`: ENUM('local', 'google') DEFAULT 'local' | Phương thức xác thực
  - `provider_id`: VARCHAR(191) NULL UNIQUE | Google Sub ID định danh
  - `status`: ENUM('active', 'inactive', 'banned', 'pending_verification') DEFAULT 'pending_verification'
  - `email_verified_at`: TIMESTAMP NULL | Thời điểm xác minh email
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  - `deleted_at`: TIMESTAMP NULL | Phục vụ Soft Delete
- **Indexes:**
  - `idx_users_role_id` (`role_id`)
  - `idx_users_status` (`status`)

#### 3. Bảng `user_profiles`
- **Mục đích:** Lưu hồ sơ học tập và thiết lập cá nhân của sinh viên (Quan hệ 1-1 với `users`).
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL UNIQUE | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `university_name`: VARCHAR(150) NULL | Tên trường đại học
  - `major_id`: INT UNSIGNED NULL | FK $\rightarrow$ `academic_majors(id)` ON DELETE SET NULL
  - `student_code`: VARCHAR(50) NULL | Mã số sinh viên (MSSV)
  - `academic_year`: VARCHAR(20) NULL | Khóa học (ví dụ: K20, 2021-2025)
  - `bio`: TEXT NULL | Giới thiệu ngắn
  - `daily_study_goal_minutes`: INT UNSIGNED DEFAULT 60 | Mục tiêu số phút học mỗi ngày
  - `preferred_learning_mode`: ENUM('general', 'document', 'exercise_tutor') DEFAULT 'document'
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

#### 4. Bảng `user_tokens`
- **Mục đích:** Lưu trữ các token bảo mật (Refresh Token, Token đặt lại mật khẩu, Token xác thực email).
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `token_type`: ENUM('refresh_token', 'reset_password', 'email_verification') NOT NULL
  - `token_hash`: VARCHAR(128) NOT NULL | Băm SHA-256 của token
  - `expires_at`: DATETIME NOT NULL | Hạn sử dụng
  - `is_revoked`: TINYINT(1) DEFAULT 0 | 1 = Đã bị hủy
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_tokens_user_type` (`user_id`, `token_type`)
  - `idx_tokens_hash` (`token_hash`)

---

### Phân hệ 2: Cấu trúc Tri thức Hàn lâm (Academic Taxonomy)

#### 5. Bảng `academic_majors`
- **Mục đích:** Danh mục các chuyên ngành học đại học (Ví dụ: Công nghệ thông tin, Quản trị kinh doanh).
- **Cấu trúc:**
  - `id`: INT UNSIGNED AUTO_INCREMENT | PK
  - `code`: VARCHAR(50) NOT NULL UNIQUE | Mã chuyên ngành (CS, SE, BA, ...)
  - `name`: VARCHAR(150) NOT NULL | Tên đầy đủ chuyên ngành
  - `description`: TEXT NULL
  - `is_active`: TINYINT(1) DEFAULT 1
  - `created_by`: BIGINT UNSIGNED NULL | FK $\rightarrow$ `users(id)` ON DELETE SET NULL
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

#### 6. Bảng `courses`
- **Mục đích:** Danh mục môn học trực thuộc chuyên ngành (Ví dụ: Cấu trúc dữ liệu và giải thuật).
- **Cấu trúc:**
  - `id`: INT UNSIGNED AUTO_INCREMENT | PK
  - `major_id`: INT UNSIGNED NOT NULL | FK $\rightarrow$ `academic_majors(id)` ON DELETE CASCADE
  - `code`: VARCHAR(50) NOT NULL | Mã môn học (CS102, ...)
  - `name`: VARCHAR(150) NOT NULL | Tên môn học
  - `description`: TEXT NULL
  - `semester_order`: TINYINT UNSIGNED NULL | Học kỳ đề xuất (1, 2, 3...)
  - `is_active`: TINYINT(1) DEFAULT 1
  - `created_by`: BIGINT UNSIGNED NULL | FK $\rightarrow$ `users(id)` ON DELETE SET NULL
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_courses_major` (`major_id`)
  - `idx_courses_code` (`code`)

#### 7. Bảng `chapters`
- **Mục đích:** Danh mục chương/bài học trong một môn học.
- **Cấu trúc:**
  - `id`: INT UNSIGNED AUTO_INCREMENT | PK
  - `course_id`: INT UNSIGNED NOT NULL | FK $\rightarrow$ `courses(id)` ON DELETE CASCADE
  - `chapter_number`: SMALLINT UNSIGNED NOT NULL | Thứ tự chương (Chương 1, Chương 2)
  - `title`: VARCHAR(200) NOT NULL | Tiêu đề chương
  - `description`: TEXT NULL
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_chapters_course_order` (`course_id`, `chapter_number`)

---

### Phân hệ 3: Thư viện Tài liệu & Xử lý RAG (Knowledge & RAG Chunks)

#### 8. Bảng `documents`
- **Mục đích:** Quản lý tài liệu học tập do người dùng tải lên, trạng thái kiểm duyệt công khai và trạng thái xử lý AI.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` (Người tải lên)
  - `chapter_id`: INT UNSIGNED NULL | FK $\rightarrow$ `chapters(id)` ON DELETE SET NULL
  - `title`: VARCHAR(255) NOT NULL | Tên hiển thị tài liệu
  - `description`: TEXT NULL
  - `file_path`: VARCHAR(500) NOT NULL | Đường dẫn lưu trữ tệp trên server
  - `file_name`: VARCHAR(255) NOT NULL | Tên file gốc ban đầu
  - `file_type`: VARCHAR(20) NOT NULL | pdf, docx, pptx, txt, jpg, jpeg, png
  - `mime_type`: VARCHAR(100) NOT NULL | application/pdf, etc.
  - `file_size_bytes`: BIGINT UNSIGNED NOT NULL | Dung lượng tính bằng bytes
  - `total_pages`: INT UNSIGNED NULL | Tổng số trang (với PDF/DOCX/PPTX)
  - `visibility`: ENUM('private', 'public_pending', 'public_approved', 'public_rejected') DEFAULT 'private'
  - `rejection_reason`: TEXT NULL | Lý do nếu Admin từ chối duyệt
  - `reviewed_by`: BIGINT UNSIGNED NULL | FK $\rightarrow$ `users(id)` (Admin duyệt)
  - `reviewed_at`: DATETIME NULL
  - `processing_status`: ENUM('pending', 'parsing', 'chunking', 'embedding', 'completed', 'failed') DEFAULT 'pending'
  - `processing_error`: TEXT NULL | Ghi nhận chi tiết lỗi xử lý AI nếu có
  - `is_archived`: TINYINT(1) DEFAULT 0
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  - `deleted_at`: TIMESTAMP NULL
- **Indexes:**
  - `idx_docs_user_vis` (`user_id`, `visibility`)
  - `idx_docs_chapter` (`chapter_id`)
  - `idx_docs_status` (`processing_status`)

#### 9. Bảng `document_chunks`
- **Mục đích:** Lưu trữ metadata và trích đoạn văn bản của từng chunk tài liệu phục vụ đối chiếu và trích dẫn trong RAG.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `document_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `documents(id)` ON DELETE CASCADE
  - `chunk_index`: INT UNSIGNED NOT NULL | Vị trí thứ tự đoạn trong tài liệu (0, 1, 2...)
  - `page_number`: INT UNSIGNED NULL | Số trang tương ứng (cho việc footnote citation)
  - `chunk_text`: MEDIUMTEXT NOT NULL | Toàn bộ nội dung văn bản của đoạn
  - `token_count`: INT UNSIGNED NOT NULL | Số token ước tính của đoạn
  - `chroma_id`: VARCHAR(64) NOT NULL UNIQUE | UUID định danh vector trong ChromaDB
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_chunks_doc_page` (`document_id`, `page_number`)
  - `idx_chunks_chroma` (`chroma_id`)

#### 10. Bảng `document_processing_jobs`
- **Mục đích:** Theo dõi hàng đợi tác vụ xử lý tài liệu giữa PHP Backend và FastAPI AI Microservice.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `document_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `documents(id)` ON DELETE CASCADE
  - `job_type`: ENUM('parse_text', 'generate_embeddings', 'reindex') NOT NULL
  - `status`: ENUM('queued', 'processing', 'completed', 'failed') DEFAULT 'queued'
  - `attempts`: TINYINT UNSIGNED DEFAULT 0 | Số lần đã thử lại
  - `payload`: JSON NULL | Tham số cấu hình gửi kèm
  - `error_message`: TEXT NULL
  - `started_at`: DATETIME NULL
  - `finished_at`: DATETIME NULL
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_jobs_status_type` (`status`, `job_type`)

---

### Phân hệ 4: Trợ lý Học tập AI (Conversations & Citations)

#### 11. Bảng `conversations`
- **Mục đích:** Quản lý các phiên trò chuyện học tập giữa sinh viên và AI.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `title`: VARCHAR(255) NOT NULL DEFAULT 'Cuộc trò chuyện mới'
  - `learning_mode`: ENUM('general', 'document', 'exercise_tutor') NOT NULL DEFAULT 'document'
  - `document_id`: BIGINT UNSIGNED NULL | FK $\rightarrow$ `documents(id)` ON DELETE SET NULL (Nếu khóa theo tài liệu)
  - `course_id`: INT UNSIGNED NULL | FK $\rightarrow$ `courses(id)` ON DELETE SET NULL (Nếu theo môn)
  - `is_pinned`: TINYINT(1) DEFAULT 0
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  - `deleted_at`: TIMESTAMP NULL
- **Indexes:**
  - `idx_conv_user_updated` (`user_id`, `updated_at`)
  - `idx_conv_doc` (`document_id`)

#### 12. Bảng `conversation_messages`
- **Mục đích:** Lưu trữ nội dung từng tin nhắn trong cuộc trò chuyện, kèm metadata trích dẫn nguồn RAG.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `conversation_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `conversations(id)` ON DELETE CASCADE
  - `sender_type`: ENUM('user', 'assistant', 'system') NOT NULL
  - `content`: MEDIUMTEXT NOT NULL | Nội dung tin nhắn (Markdown format)
  - `is_document_based`: TINYINT(1) DEFAULT 0 | 1 = Câu trả lời căn cứ vào tài liệu RAG
  - `citations`: JSON NULL | Mảng JSON danh sách trích dẫn: `[{"document_id": 12, "title": "DSA.pdf", "page": 45, "chunk_id": 105, "similarity": 0.82}]`
  - `token_usage`: INT UNSIGNED DEFAULT 0
  - `feedback_rating`: ENUM('none', 'like', 'dislike') DEFAULT 'none'
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_messages_conv_created` (`conversation_id`, `created_at`)

---

### Phân hệ 5: Đánh giá & Ôn tập (Quizzes & Flashcards)

#### 13. Bảng `quizzes`
- **Mục đích:** Lưu trữ bộ đề bài trắc nghiệm do AI sinh hoặc do người dùng tạo.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `title`: VARCHAR(255) NOT NULL
  - `description`: TEXT NULL
  - `source_type`: ENUM('document', 'topic', 'manual') NOT NULL
  - `source_document_id`: BIGINT UNSIGNED NULL | FK $\rightarrow$ `documents(id)` ON DELETE SET NULL
  - `course_id`: INT UNSIGNED NULL | FK $\rightarrow$ `courses(id)` ON DELETE SET NULL
  - `chapter_id`: INT UNSIGNED NULL | FK $\rightarrow$ `chapters(id)` ON DELETE SET NULL
  - `difficulty_level`: ENUM('easy', 'medium', 'hard', 'mixed') DEFAULT 'mixed'
  - `total_questions`: SMALLINT UNSIGNED NOT NULL DEFAULT 10
  - `duration_minutes`: SMALLINT UNSIGNED DEFAULT 15 | 0 = Không giới hạn thời gian
  - `is_public`: TINYINT(1) DEFAULT 0
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  - `deleted_at`: TIMESTAMP NULL
- **Indexes:**
  - `idx_quizzes_user` (`user_id`)
  - `idx_quizzes_doc` (`source_document_id`)

#### 14. Bảng `quiz_questions`
- **Mục đích:** Lưu từng câu hỏi trắc nghiệm, các lựa chọn A/B/C/D, đáp án đúng và lời giải thích.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `quiz_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `quizzes(id)` ON DELETE CASCADE
  - `question_order`: SMALLINT UNSIGNED NOT NULL | Thứ tự câu hỏi
  - `question_text`: TEXT NOT NULL | Đề bài câu hỏi
  - `options`: JSON NOT NULL | Dạng: `[{"key": "A", "text": "Đáp án A"}, {"key": "B", "text": "Đáp án B"}, ...]`
  - `correct_option`: VARCHAR(10) NOT NULL | "A", "B", "C", hoặc "D"
  - `explanation`: TEXT NOT NULL | Lời giải thích tại sao đúng/sai
  - `topic_tag`: VARCHAR(100) NULL | Nhãn chủ đề kiến thức (ví dụ: "Cây AVL", "Chuẩn hóa BCNF")
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_questions_quiz_order` (`quiz_id`, `question_order`)
  - `idx_questions_topic` (`topic_tag`)

#### 15. Bảng `quiz_attempts`
- **Mục đích:** Lưu lịch sử các lần sinh viên làm bài trắc nghiệm.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `quiz_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `quizzes(id)` ON DELETE CASCADE
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `score`: DECIMAL(5,2) NOT NULL DEFAULT 0.00 | Thang điểm 100
  - `total_correct`: SMALLINT UNSIGNED NOT NULL DEFAULT 0
  - `total_questions`: SMALLINT UNSIGNED NOT NULL
  - `time_spent_seconds`: INT UNSIGNED NOT NULL DEFAULT 0
  - `completed_at`: DATETIME NOT NULL
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_attempts_user_quiz` (`user_id`, `quiz_id`)

#### 16. Bảng `quiz_attempt_answers`
- **Mục đích:** Lưu chi tiết đáp án sinh viên đã chọn cho từng câu hỏi trong lần thi.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `attempt_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `quiz_attempts(id)` ON DELETE CASCADE
  - `question_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `quiz_questions(id)` ON DELETE CASCADE
  - `selected_option`: VARCHAR(10) NULL | Phương án sinh viên chọn (NULL nếu bỏ qua)
  - `is_correct`: TINYINT(1) NOT NULL DEFAULT 0
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_attempt_answers` (`attempt_id`, `question_id`)

#### 17. Bảng `flashcard_sets`
- **Mục đích:** Quản lý bộ thẻ Flashcard (ví dụ: "Từ vựng AI", "Công thức Xác suất").
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `title`: VARCHAR(255) NOT NULL
  - `description`: TEXT NULL
  - `course_id`: INT UNSIGNED NULL | FK $\rightarrow$ `courses(id)` ON DELETE SET NULL
  - `document_id`: BIGINT UNSIGNED NULL | FK $\rightarrow$ `documents(id)` ON DELETE SET NULL
  - `total_cards`: INT UNSIGNED DEFAULT 0
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  - `deleted_at`: TIMESTAMP NULL

#### 18. Bảng `flashcards`
- **Mục đích:** Lưu thông tin từng thẻ Flashcard và trạng thái thuật toán lặp lại ngắt quãng (SM-2).
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `set_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `flashcard_sets(id)` ON DELETE CASCADE
  - `front_text`: TEXT NOT NULL | Thuật ngữ / Khái niệm / Câu hỏi
  - `back_text`: TEXT NOT NULL | Định nghĩa / Đáp án / Công thức
  - `hint`: TEXT NULL | Gợi ý khi bí
  - `repetition_level`: SMALLINT UNSIGNED DEFAULT 0 | Số lần ôn tập thành công liên tiếp
  - `ease_factor`: DECIMAL(4,2) DEFAULT 2.50 | Hệ số dễ nhớ SM-2
  - `interval_days`: INT UNSIGNED DEFAULT 1 | Khoảng cách ngày đến lần ôn tiếp theo
  - `next_review_at`: DATETIME NOT NULL | Thời điểm cần ôn tập tiếp
  - `last_reviewed_at`: DATETIME NULL
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_cards_set_review` (`set_id`, `next_review_at`)

#### 19. Bảng `flashcard_reviews`
- **Mục đích:** Lưu lịch sử các lần ôn thẻ (Again, Hard, Good, Easy) để phân tích khả năng ghi nhớ.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `flashcard_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `flashcards(id)` ON DELETE CASCADE
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `rating`: ENUM('again', 'hard', 'good', 'easy') NOT NULL
  - `reviewed_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_reviews_user_card` (`user_id`, `flashcard_id`)

---

### Phân hệ 6: Năng suất & Cá nhân hóa (Productivity & Roadmaps)

#### 20. Bảng `study_tasks`
- **Mục đích:** Quản lý danh sách nhiệm vụ học tập, bài tập về nhà, lịch thi, deadline cá nhân.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `course_id`: INT UNSIGNED NULL | FK $\rightarrow$ `courses(id)` ON DELETE SET NULL
  - `title`: VARCHAR(255) NOT NULL | Tiêu đề nhiệm vụ
  - `description`: TEXT NULL
  - `task_type`: ENUM('assignment', 'exam', 'reading', 'revision', 'personal') DEFAULT 'assignment'
  - `priority`: ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium'
  - `status`: ENUM('todo', 'in_progress', 'completed', 'cancelled') DEFAULT 'todo'
  - `due_date`: DATETIME NULL | Ngày hết hạn
  - `estimated_minutes`: INT UNSIGNED DEFAULT 60 | Thời lượng dự tính (phút)
  - `completed_at`: DATETIME NULL
  - `google_calendar_event_id`: VARCHAR(255) NULL | ID sự kiện tương ứng trên Google Calendar
  - `sync_status`: ENUM('not_synced', 'synced', 'sync_failed') DEFAULT 'not_synced'
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  - `deleted_at`: TIMESTAMP NULL
- **Indexes:**
  - `idx_tasks_user_status_due` (`user_id`, `status`, `due_date`)
  - `idx_tasks_gcal` (`google_calendar_event_id`)

#### 21. Bảng `study_notes`
- **Mục đích:** Ghi chú học tập thông minh cá nhân (Markdown). Hoàn toàn riêng tư, không ai ngoài sinh viên đọc được.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `course_id`: INT UNSIGNED NULL | FK $\rightarrow$ `courses(id)` ON DELETE SET NULL
  - `chapter_id`: INT UNSIGNED NULL | FK $\rightarrow$ `chapters(id)` ON DELETE SET NULL
  - `document_id`: BIGINT UNSIGNED NULL | FK $\rightarrow$ `documents(id)` ON DELETE SET NULL
  - `title`: VARCHAR(255) NOT NULL
  - `content_markdown`: MEDIUMTEXT NOT NULL
  - `tags`: VARCHAR(255) NULL | Danh sách thẻ phân loại, phân cách bằng dấu phẩy
  - `is_pinned`: TINYINT(1) DEFAULT 0
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
  - `deleted_at`: TIMESTAMP NULL
- **Indexes:**
  - `idx_notes_user_updated` (`user_id`, `updated_at`)

#### 22. Bảng `study_sessions`
- **Mục đích:** Ghi lại các phiên học tập thực tế (Pomodoro Focus và Break) để thống kê thời gian học tập.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `task_id`: BIGINT UNSIGNED NULL | FK $\rightarrow$ `study_tasks(id)` ON DELETE SET NULL
  - `course_id`: INT UNSIGNED NULL | FK $\rightarrow$ `courses(id)` ON DELETE SET NULL
  - `session_type`: ENUM('pomodoro_focus', 'short_break', 'long_break', 'free_study') NOT NULL
  - `duration_minutes`: SMALLINT UNSIGNED NOT NULL | Thời gian cài đặt (ví dụ: 25)
  - `actual_minutes`: SMALLINT UNSIGNED NOT NULL | Thời gian thực sự tập trung
  - `status`: ENUM('completed', 'abandoned', 'interrupted') DEFAULT 'completed'
  - `notes`: TEXT NULL
  - `started_at`: DATETIME NOT NULL
  - `ended_at`: DATETIME NOT NULL
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_sessions_user_date` (`user_id`, `started_at`)

#### 23. Bảng `learning_goals`
- **Mục đích:** Thiết lập mục tiêu học tập cá nhân (Ví dụ: "Hoàn thành 3 chương môn Giải tích trước 15/12").
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `course_id`: INT UNSIGNED NULL | FK $\rightarrow$ `courses(id)` ON DELETE SET NULL
  - `title`: VARCHAR(255) NOT NULL
  - `target_description`: TEXT NULL
  - `target_date`: DATE NOT NULL
  - `status`: ENUM('active', 'achieved', 'abandoned') DEFAULT 'active'
  - `progress_percent`: DECIMAL(5,2) DEFAULT 0.00
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

#### 24. Bảng `learning_roadmaps`
- **Mục đích:** Lộ trình học tập do AI tự động hoạch định dựa trên mục tiêu học tập.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `goal_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `learning_goals(id)` ON DELETE CASCADE
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `title`: VARCHAR(255) NOT NULL
  - `overview`: TEXT NULL
  - `total_milestones`: SMALLINT UNSIGNED DEFAULT 0
  - `completed_milestones`: SMALLINT UNSIGNED DEFAULT 0
  - `ai_adjustment_notes`: TEXT NULL | Lời khuyên/đề xuất tinh chỉnh từ AI khi tiến độ chậm
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

#### 25. Bảng `roadmap_milestones`
- **Mục đích:** Từng cột mốc giai đoạn cụ thể trong lộ trình học tập.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `roadmap_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `learning_roadmaps(id)` ON DELETE CASCADE
  - `milestone_order`: SMALLINT UNSIGNED NOT NULL
  - `title`: VARCHAR(255) NOT NULL
  - `description`: TEXT NULL
  - `recommended_duration_days`: SMALLINT UNSIGNED DEFAULT 7
  - `status`: ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending'
  - `deadline`: DATE NULL
  - `completed_at`: DATETIME NULL
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_milestones_roadmap_order` (`roadmap_id`, `milestone_order`)

#### 26. Bảng `learning_reports`
- **Mục đích:** Báo cáo phân tích học tập định kỳ tuần/tháng tổng hợp tiến độ, điểm mạnh, điểm yếu.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `report_period`: ENUM('weekly', 'monthly') NOT NULL
  - `period_start`: DATE NOT NULL
  - `period_end`: DATE NOT NULL
  - `total_study_minutes`: INT UNSIGNED DEFAULT 0
  - `total_quizzes_taken`: SMALLINT UNSIGNED DEFAULT 0
  - `average_quiz_score`: DECIMAL(5,2) DEFAULT 0.00
  - `strong_topics`: JSON NULL | Mảng nhãn chủ đề sinh viên làm tốt (>80% chính xác)
  - `weak_topics`: JSON NULL | Mảng nhãn chủ đề sinh viên hay sai (<50% chính xác)
  - `ai_feedback_summary`: TEXT NULL | Nhận xét tổng quan của AI Assistant
  - `ai_action_plan`: TEXT NULL | Đề xuất hành động cần cải thiện
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_reports_user_period` (`user_id`, `period_start`, `period_end`)

---

### Phân hệ 7: Tích hợp & Thông báo (Integrations & Notifications)

#### 27. Bảng `google_calendar_connections`
- **Mục đích:** Lưu thông tin kết nối OAuth2 với tài khoản Google Calendar của sinh viên.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL UNIQUE | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `calendar_id`: VARCHAR(255) DEFAULT 'primary'
  - `access_token_encrypted`: TEXT NOT NULL | Mã hóa AES-256
  - `refresh_token_encrypted`: TEXT NOT NULL | Mã hóa AES-256
  - `token_expires_at`: DATETIME NOT NULL
  - `sync_token`: VARCHAR(255) NULL | Dùng cho truy vấn đồng bộ gia số
  - `is_sync_enabled`: TINYINT(1) DEFAULT 1
  - `last_synced_at`: DATETIME NULL
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

#### 28. Bảng `telegram_connections`
- **Mục đích:** Lưu thông tin tài khoản Telegram đã liên kết để nhận thông báo.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL UNIQUE | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `telegram_chat_id`: BIGINT UNIQUE NOT NULL | ID cuộc trò chuyện Telegram
  - `telegram_username`: VARCHAR(100) NULL
  - `verification_code`: VARCHAR(32) NULL | Mã kích hoạt bot gửi cho người dùng
  - `is_verified`: TINYINT(1) DEFAULT 0
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

#### 29. Bảng `notification_preferences`
- **Mục đích:** Cấu hình bật/tắt nhận thông báo của người dùng theo từng kênh và loại tin.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL UNIQUE | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `web_enabled`: TINYINT(1) DEFAULT 1
  - `email_enabled`: TINYINT(1) DEFAULT 1
  - `telegram_enabled`: TINYINT(1) DEFAULT 0
  - `notify_task_due`: TINYINT(1) DEFAULT 1
  - `notify_pomodoro`: TINYINT(1) DEFAULT 1
  - `notify_doc_approved`: TINYINT(1) DEFAULT 1
  - `notify_weekly_report`: TINYINT(1) DEFAULT 1
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

#### 30. Bảng `notifications`
- **Mục đích:** Lưu thông báo hiển thị trên giao diện Website (In-app notification).
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NOT NULL | FK $\rightarrow$ `users(id)` ON DELETE CASCADE
  - `title`: VARCHAR(255) NOT NULL
  - `message`: TEXT NOT NULL
  - `type`: ENUM('system', 'task_reminder', 'quiz_result', 'document_status', 'ai_recommendation', 'security') NOT NULL
  - `channel`: ENUM('web', 'email', 'telegram', 'all') DEFAULT 'web'
  - `data_payload`: JSON NULL | Chi tiết đường link chuyển hướng khi click
  - `is_read`: TINYINT(1) DEFAULT 0
  - `read_at`: DATETIME NULL
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_notifs_user_read` (`user_id`, `is_read`, `created_at`)

---

### Phân hệ 8: Quản trị & Giám sát Hệ thống (Governance & Audit)

#### 31. Bảng `ai_usage_logs`
- **Mục đích:** Giám sát chi tiết mức tiêu thụ token, chi phí và thời gian đáp ứng của AI.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NULL | FK $\rightarrow$ `users(id)` ON DELETE SET NULL (NULL nếu là Guest Demo)
  - `feature_name`: ENUM('chat_general', 'chat_document', 'chat_exercise', 'quiz_gen', 'flashcard_gen', 'doc_summarize', 'roadmap_gen', 'public_demo') NOT NULL
  - `provider`: VARCHAR(50) NOT NULL DEFAULT 'gemini'
  - `model_name`: VARCHAR(100) NOT NULL DEFAULT 'gemini-1.5-flash'
  - `prompt_tokens`: INT UNSIGNED DEFAULT 0
  - `completion_tokens`: INT UNSIGNED DEFAULT 0
  - `total_tokens`: INT UNSIGNED DEFAULT 0
  - `latency_ms`: INT UNSIGNED DEFAULT 0 | Thời gian phản hồi tính bằng mili-giây
  - `status`: ENUM('success', 'failed') DEFAULT 'success'
  - `error_message`: TEXT NULL
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_ai_logs_feature_created` (`feature_name`, `created_at`)
  - `idx_ai_logs_user` (`user_id`)

#### 32. Bảng `system_logs`
- **Mục đích:** Nhật ký kiểm toán bảo mật (Audit Trail) các thao tác trọng yếu.
- **Cấu trúc:**
  - `id`: BIGINT UNSIGNED AUTO_INCREMENT | PK
  - `user_id`: BIGINT UNSIGNED NULL | FK $\rightarrow$ `users(id)` ON DELETE SET NULL
  - `action`: VARCHAR(100) NOT NULL | LOGIN_SUCCESS, LOGIN_FAILED, DOC_APPROVE, USER_BAN...
  - `ip_address`: VARCHAR(45) NOT NULL | Hỗ trợ IPv4 và IPv6
  - `user_agent`: VARCHAR(255) NULL
  - `details`: JSON NULL | Dữ liệu ngữ cảnh thao tác
  - `created_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- **Indexes:**
  - `idx_syslogs_action_created` (`action`, `created_at`)
  - `idx_syslogs_user` (`user_id`)

#### 33. Bảng `system_settings`
- **Mục đích:** Lưu trữ các biến cấu hình động của hệ thống, quản trị viên có thể đổi trực tiếp trên UI.
- **Cấu trúc:**
  - `id`: INT UNSIGNED AUTO_INCREMENT | PK
  - `setting_key`: VARCHAR(100) NOT NULL UNIQUE | Tên khóa cấu hình
  - `setting_value`: TEXT NOT NULL | Giá trị thiết lập
  - `description`: VARCHAR(255) NULL
  - `updated_by`: BIGINT UNSIGNED NULL | FK $\rightarrow$ `users(id)` ON DELETE SET NULL
  - `updated_at`: TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
