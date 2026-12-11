# 07. SƠ ĐỒ QUAN HỆ THỰC THỂ (ENTITY-RELATIONSHIP DIAGRAM - ERD)
## Dự án: StudyMate AI

---

## 1. Sơ đồ Thực thể Quan hệ Tổng thể (Complete System ERD)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "has"
    USERS ||--|| USER_PROFILES : "owns"
    USERS ||--o{ USER_TOKENS : "generates"
    USERS ||--|| NOTIFICATION_PREFERENCES : "configures"
    USERS ||--o| GOOGLE_CALENDAR_CONNECTIONS : "links"
    USERS ||--o| TELEGRAM_CONNECTIONS : "links"
    
    ACADEMIC_MAJORS ||--o{ COURSES : "contains"
    COURSES ||--o{ CHAPTERS : "divides into"
    
    USERS ||--o{ DOCUMENTS : "uploads"
    CHAPTERS ||--o{ DOCUMENTS : "categorizes"
    DOCUMENTS ||--o{ DOCUMENT_CHUNKS : "splits into"
    DOCUMENTS ||--o{ DOCUMENT_PROCESSING_JOBS : "tracks"
    
    USERS ||--o{ CONVERSATIONS : "starts"
    DOCUMENTS ||--o{ CONVERSATIONS : "grounds"
    CONVERSATIONS ||--o{ CONVERSATION_MESSAGES : "contains"
    
    USERS ||--o{ QUIZZES : "creates"
    DOCUMENTS ||--o{ QUIZZES : "generates from"
    QUIZZES ||--o{ QUIZ_QUESTIONS : "includes"
    QUIZZES ||--o{ QUIZ_ATTEMPTS : "records"
    USERS ||--o{ QUIZ_ATTEMPTS : "takes"
    QUIZ_ATTEMPTS ||--o{ QUIZ_ATTEMPT_ANSWERS : "details"
    QUIZ_QUESTIONS ||--o{ QUIZ_ATTEMPT_ANSWERS : "evaluates"
    
    USERS ||--o{ FLASHCARD_SETS : "owns"
    FLASHCARD_SETS ||--o{ FLASHCARDS : "contains"
    FLASHCARDS ||--o{ FLASHCARD_REVIEWS : "tracks review"
    USERS ||--o{ FLASHCARD_REVIEWS : "performs"
    
    USERS ||--o{ STUDY_TASKS : "manages"
    COURSES ||--o{ STUDY_TASKS : "associates"
    USERS ||--o{ STUDY_NOTES : "writes"
    COURSES ||--o{ STUDY_NOTES : "tags"
    USERS ||--o{ STUDY_SESSIONS : "conducts"
    STUDY_TASKS ||--o{ STUDY_SESSIONS : "logs"
    
    USERS ||--o{ LEARNING_GOALS : "sets"
    LEARNING_GOALS ||--|| LEARNING_ROADMAPS : "generates"
    LEARNING_ROADMAPS ||--o{ ROADMAP_MILESTONES : "schedules"
    USERS ||--o{ LEARNING_REPORTS : "receives"
    
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ AI_USAGE_LOGS : "logs consumption"
    USERS ||--o{ SYSTEM_LOGS : "audits action"

    ROLES {
        tinyint id PK
        varchar code UK
        varchar name
    }

    USERS {
        bigint id PK
        tinyint role_id FK
        varchar email UK
        varchar password_hash
        varchar full_name
        enum auth_provider
        varchar provider_id UK
        enum status
    }

    USER_PROFILES {
        bigint id PK
        bigint user_id FK,UK
        varchar university_name
        int major_id FK
        varchar student_code
        int daily_study_goal_minutes
    }

    DOCUMENTS {
        bigint id PK
        bigint user_id FK
        int chapter_id FK
        varchar title
        varchar file_path
        enum visibility
        enum processing_status
    }

    DOCUMENT_CHUNKS {
        bigint id PK
        bigint document_id FK
        int chunk_index
        int page_number
        mediumtext chunk_text
        varchar chroma_id UK
    }

    CONVERSATIONS {
        bigint id PK
        bigint user_id FK
        varchar title
        enum learning_mode
        bigint document_id FK
    }

    CONVERSATION_MESSAGES {
        bigint id PK
        bigint conversation_id FK
        enum sender_type
        mediumtext content
        json citations
        tinyint is_document_based
    }

    QUIZZES {
        bigint id PK
        bigint user_id FK
        varchar title
        enum difficulty_level
        smallint total_questions
    }

    QUIZ_QUESTIONS {
        bigint id PK
        bigint quiz_id FK
        text question_text
        json options
        varchar correct_option
        text explanation
        varchar topic_tag
    }

    QUIZ_ATTEMPTS {
        bigint id PK
        bigint quiz_id FK
        bigint user_id FK
        decimal score
        smallint total_correct
    }

    FLASHCARDS {
        bigint id PK
        bigint set_id FK
        text front_text
        text back_text
        decimal ease_factor
        int interval_days
        datetime next_review_at
    }

    STUDY_TASKS {
        bigint id PK
        bigint user_id FK
        varchar title
        enum task_type
        enum priority
        enum status
        datetime due_date
        varchar google_calendar_event_id
    }
```

---

## 2. Các Sơ đồ Quan hệ Phân hệ Trọng yếu (Sub-ERDs)

### 2.1. Phân hệ Tài liệu & Liên kết Vector RAG (Documents $\leftrightarrow$ Chunks $\leftrightarrow$ ChromaDB)

```mermaid
erDiagram
    USERS ||--o{ DOCUMENTS : "uploads (user_id)"
    CHAPTERS ||--o{ DOCUMENTS : "categorizes (chapter_id)"
    DOCUMENTS ||--o{ DOCUMENT_CHUNKS : "chunks into (document_id)"
    DOCUMENTS ||--o{ DOCUMENT_PROCESSING_JOBS : "tracks (document_id)"
    
    DOCUMENTS {
        bigint id PK
        bigint user_id FK
        int chapter_id FK
        varchar title
        varchar file_path
        enum visibility
        enum processing_status
        int total_pages
    }
    
    DOCUMENT_CHUNKS {
        bigint id PK
        bigint document_id FK
        int chunk_index
        int page_number
        mediumtext chunk_text
        int token_count
        varchar chroma_id UK "UUID mapping to ChromaDB vector"
    }

    DOCUMENT_PROCESSING_JOBS {
        bigint id PK
        bigint document_id FK
        enum job_type
        enum status
        tinyint attempts
    }
```

> **Nguyên lý liên kết ChromaDB:**
> - `document_chunks.chroma_id` là mã UUID duy nhất được dùng làm `id` của vector trong ChromaDB.
> - Khi thực hiện tìm kiếm ngữ nghĩa (RAG), ChromaDB trả về danh sách các `chroma_id` phù hợp nhất kèm khoảng cách (cosine distance).
> - FastAPI / PHP truy vấn ngược bảng `document_chunks` thông qua `chroma_id` để lấy đoạn văn bản gốc (`chunk_text`), số trang (`page_number`), và kiểm tra quyền sở hữu của `documents.user_id` hoặc trạng thái `documents.visibility = 'public_approved'`.

---

### 2.2. Phân hệ Trắc nghiệm Đánh giá (Quizzes & Question Bank)

```mermaid
erDiagram
    USERS ||--o{ QUIZZES : "creates"
    DOCUMENTS ||--o{ QUIZZES : "sources"
    QUIZZES ||--o{ QUIZ_QUESTIONS : "has"
    QUIZZES ||--o{ QUIZ_ATTEMPTS : "attempted"
    USERS ||--o{ QUIZ_ATTEMPTS : "submits"
    QUIZ_ATTEMPTS ||--o{ QUIZ_ATTEMPT_ANSWERS : "contains"
    QUIZ_QUESTIONS ||--o{ QUIZ_ATTEMPT_ANSWERS : "evaluates"

    QUIZZES {
        bigint id PK
        bigint user_id FK
        varchar title
        enum source_type
        bigint source_document_id FK
        enum difficulty_level
        smallint total_questions
        smallint duration_minutes
    }

    QUIZ_QUESTIONS {
        bigint id PK
        bigint quiz_id FK
        smallint question_order
        text question_text
        json options
        varchar correct_option
        text explanation
        varchar topic_tag
    }

    QUIZ_ATTEMPTS {
        bigint id PK
        bigint quiz_id FK
        bigint user_id FK
        decimal score
        smallint total_correct
        smallint total_questions
        int time_spent_seconds
        datetime completed_at
    }

    QUIZ_ATTEMPT_ANSWERS {
        bigint id PK
        bigint attempt_id FK
        bigint question_id FK
        varchar selected_option
        tinyint is_correct
    }
```

---

### 2.3. Phân hệ Năng suất Học tập & Lịch trình (Productivity & Calendar Sync)

```mermaid
erDiagram
    USERS ||--o{ STUDY_TASKS : "plans"
    COURSES ||--o{ STUDY_TASKS : "subjects"
    USERS ||--o| GOOGLE_CALENDAR_CONNECTIONS : "authorizes"
    STUDY_TASKS ||--o{ STUDY_SESSIONS : "focuses"
    USERS ||--o{ STUDY_SESSIONS : "records"
    USERS ||--o{ STUDY_NOTES : "writes"

    STUDY_TASKS {
        bigint id PK
        bigint user_id FK
        int course_id FK
        varchar title
        enum task_type
        enum priority
        enum status
        datetime due_date
        varchar google_calendar_event_id
        enum sync_status
    }

    GOOGLE_CALENDAR_CONNECTIONS {
        bigint id PK
        bigint user_id FK,UK
        varchar calendar_id
        text access_token_encrypted
        text refresh_token_encrypted
        datetime token_expires_at
        varchar sync_token
        tinyint is_sync_enabled
    }

    STUDY_SESSIONS {
        bigint id PK
        bigint user_id FK
        bigint task_id FK
        enum session_type
        smallint duration_minutes
        smallint actual_minutes
        enum status
        datetime started_at
        datetime ended_at
    }

    STUDY_NOTES {
        bigint id PK
        bigint user_id FK
        int course_id FK
        varchar title
        mediumtext content_markdown
        varchar tags
        tinyint is_pinned
    }
```

---

## 3. Chiến lược Khóa ngoại & Ràng buộc Xóa (Foreign Key Cascade Rules)

| Bảng cha | Bảng con | Khóa ngoại | Hành vi khi XÓA bảng cha (`ON DELETE`) | Giải thích lý do nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- |
| `users` | `user_profiles` | `user_id` | **CASCADE** | Xóa tài khoản người dùng thì toàn bộ hồ sơ cá nhân biến mất theo. |
| `users` | `documents` | `user_id` | **RESTRICT** *(hoặc Soft Delete)* | Tránh mất tài liệu quan trọng; ưu tiên gắn cờ `deleted_at` của user thay vì xóa vật lý. |
| `documents` | `document_chunks`| `document_id` | **CASCADE** | Xóa tài liệu thì toàn bộ các đoạn văn bản (chunks) phải được dọn dẹp sạch sẽ. |
| `documents` | `document_processing_jobs` | `document_id` | **CASCADE** | Xóa tài liệu thì hủy luôn các công việc xử lý liên quan. |
| `conversations` | `conversation_messages` | `conversation_id` | **CASCADE** | Xóa cuộc hội thoại thì toàn bộ tin nhắn bên trong bị xóa triệt để. |
| `quizzes` | `quiz_questions` | `quiz_id` | **CASCADE** | Xóa bộ đề thì các câu hỏi trắc nghiệm của đề đó bị xóa. |
| `quizzes` | `quiz_attempts` | `quiz_id` | **CASCADE** | Xóa đề thi thì xóa các lượt thi liên quan. |
| `quiz_attempts`| `quiz_attempt_answers` | `attempt_id` | **CASCADE** | Xóa lượt thi thì xóa chi tiết bảng trả lời. |
| `flashcard_sets`| `flashcards` | `set_id` | **CASCADE** | Xóa bộ thẻ thì xóa toàn bộ các thẻ con. |
| `learning_goals`| `learning_roadmaps` | `goal_id` | **CASCADE** | Xóa mục tiêu học tập thì xóa lộ trình AI sinh tương ứng. |
| `courses` | `chapters` | `course_id` | **CASCADE** | Xóa môn học thì xóa các chương mục của môn đó. |
| `courses` | `study_tasks` | `course_id` | **SET NULL** | Xóa môn học thì nhiệm vụ học tập vẫn còn, chỉ không còn nhãn môn học. |
| `documents` | `study_notes` | `document_id` | **SET NULL** | Xóa tài liệu tham khảo thì ghi chú của sinh viên vẫn được bảo lưu. |
| `users` | `ai_usage_logs` | `user_id` | **SET NULL** | Xóa người dùng thì dữ liệu chi phí và hạn ngạch token vẫn được lưu để phục vụ kế toán / kiểm toán. |
