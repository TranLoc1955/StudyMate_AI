# 10. ĐẶC TẢ YÊU CẦU GIAO DIỆN LẬP TRÌNH ỨNG DỤNG (API SPECIFICATION)
## Dự án: StudyMate AI

Tài liệu này quy chuẩn toàn bộ các giao diện lập trình ứng dụng RESTful API cho cả hai tầng:
1. **Client API (PHP MVC Backend):** Dành cho Frontend tiêu thụ (`/api/v1/...`).
2. **Internal AI Microservice API (Python FastAPI):** Giao tiếp nội bộ giữa PHP Backend và AI Microservice (`/internal/v1/...`).

---

## 1. Quy chuẩn Chung (General API Standards)

### 1.1. Base URL & Versioning
- **Client REST API:** `https://studymate.ai/api/v1` (hoặc `http://localhost/api/v1`)
- **Internal AI Service API:** `http://127.0.0.1:8000/internal/v1`

### 1.2. Định dạng phản hồi chuẩn (Standard JSON Response Envelope)
Mọi phản hồi trả về từ API đều phải tuân theo cấu trúc JSON nhất quán:

```json
{
  "success": true,
  "status_code": 200,
  "message": "Thông điệp diễn giải kết quả thao tác",
  "data": { ... },
  "errors": null,
  "meta": {
    "page": 1,
    "limit": 20,
    "total": 150,
    "total_pages": 8
  }
}
```

*Trường hợp xảy ra lỗi:*
```json
{
  "success": false,
  "status_code": 422,
  "message": "Dữ liệu gửi lên không hợp lệ",
  "data": null,
  "errors": {
    "email": "Email đã được sử dụng bởi một tài khoản khác",
    "password": "Mật khẩu phải chứa ít nhất 1 ký tự đặc biệt"
  },
  "meta": null
}
```

### 1.3. Mã trạng thái HTTP (HTTP Status Codes)
- `200 OK`: Truy vấn hoặc xử lý thành công.
- `201 Created`: Tạo mới tài nguyên thành công.
- `202 Accepted`: Yêu cầu đã tiếp nhận và đang xử lý bất đồng bộ (Background processing).
- `400 Bad Request`: Cú pháp dữ liệu không hợp lệ.
- `401 Unauthorized`: Chưa đăng nhập hoặc token đã hết hạn/không hợp lệ.
- `403 Forbidden`: Người dùng đã đăng nhập nhưng không có quyền hạn truy cập tài nguyên.
- `404 Not Found`: Không tìm thấy tài nguyên yêu cầu.
- `422 Unprocessable Entity`: Dữ liệu vi phạm ràng buộc nghiệp vụ hoặc kiểm tra form thất bại.
- `429 Too Many Requests`: Gửi yêu cầu quá tần suất (Rate Limit).
- `500 Internal Server Error`: Lỗi phát sinh từ phía máy chủ.

---

## 2. Danh mục API Client (PHP MVC Backend)

---

### 2.1. Phân hệ Định danh & Tài khoản (Auth & Profile)

#### `POST /api/v1/auth/register`
- **Mô tả:** Đăng ký tài khoản sinh viên mới.
- **Quyền truy cập:** Public (Guest).
- **Request Body:**
  ```json
  {
    "full_name": "Trần Văn An",
    "email": "an.tran@example.edu.vn",
    "password": "SecurePassword123!",
    "confirm_password": "SecurePassword123!"
  }
  ```
- **Response `201 Created`:**
  ```json
  {
    "success": true,
    "message": "Đăng ký thành công. Vui lòng kiểm tra email để kích hoạt tài khoản.",
    "data": { "user_id": 101, "email": "an.tran@example.edu.vn" }
  }
  ```

#### `POST /api/v1/auth/login`
- **Mô tả:** Đăng nhập tài khoản bằng Email và Mật khẩu.
- **Quyền truy cập:** Public (Guest).
- **Request Body:**
  ```json
  {
    "email": "an.tran@example.edu.vn",
    "password": "SecurePassword123!",
    "remember_me": true
  }
  ```
- **Response `200 OK`:** Cấp token trong Header / Set-Cookie `HttpOnly`.
  ```json
  {
    "success": true,
    "message": "Đăng nhập thành công",
    "data": {
      "user": {
        "id": 101,
        "full_name": "Trần Văn An",
        "email": "an.tran@example.edu.vn",
        "role": "student"
      },
      "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."
    }
  }
  ```

#### `POST /api/v1/auth/google`
- **Mô tả:** Đăng nhập hoặc đăng ký một chạm thông qua Google OAuth Authorization Code.
- **Request Body:** `{ "code": "4/0AeanS0..." }`

#### `POST /api/v1/auth/logout`
- **Mô tả:** Đăng xuất khỏi hệ thống, hủy session và thu hồi token hiện tại.

#### `GET /api/v1/user/profile`
- **Mô tả:** Lấy thông tin tài khoản và hồ sơ học tập cá nhân.
- **Quyền truy cập:** Student, Admin (Đã xác thực).

#### `PUT /api/v1/user/profile`
- **Mô tả:** Cập nhật thông tin học tập: `university_name`, `major_id`, `student_code`, `daily_study_goal_minutes`.

---

### 2.2. Phân hệ Danh mục Hàn lâm (Academic Taxonomy)

#### `GET /api/v1/majors`
- **Mô tả:** Lấy danh sách tất cả các chuyên ngành học đang khả dụng.
- **Quyền truy cập:** Public.

#### `GET /api/v1/majors/{major_id}/courses`
- **Mô tả:** Lấy danh sách các môn học thuộc về một ngành cụ thể.

#### `GET /api/v1/courses/{course_id}/chapters`
- **Mô tả:** Lấy danh sách các chương mục của môn học.

---

### 2.3. Phân hệ Thư viện Tài liệu (Knowledge Library)

#### `GET /api/v1/documents`
- **Mô tả:** Lấy danh sách tài liệu với bộ lọc linh hoạt.
- **Query Params:**
  - `scope`: `personal` (mặc định) hoặc `public` (thư viện công khai).
  - `chapter_id`: Lọc theo chương học.
  - `course_id`: Lọc theo môn học.
  - `search`: Từ khóa tìm kiếm theo tên hoặc mô tả.
  - `page`: Số trang (mặc định 1).
  - `limit`: Số bản ghi/trang (mặc định 20).

#### `POST /api/v1/documents`
- **Mô tả:** Tải lên tài liệu học tập mới (Multipart Form-Data).
- **Quyền truy cập:** Student, Admin.
- **Payload:**
  - `file`: File nhị phân (PDF, DOCX, PPTX, TXT, JPG, PNG $\le 25\text{MB}$).
  - `title`: Chuỗi tên tài liệu.
  - `chapter_id`: ID chương mục (tùy chọn).
  - `propose_public`: `true` hoặc `false`.
- **Response `202 Accepted`:**
  ```json
  {
    "success": true,
    "message": "Tải lên thành công. Hệ thống đang tiến hành bóc tách và tạo vector AI.",
    "data": {
      "document_id": 45,
      "title": "Giao_trinh_DSA_Chuong_3.pdf",
      "processing_status": "pending",
      "visibility": "private"
    }
  }
  ```

#### `GET /api/v1/documents/{document_id}`
- **Mô tả:** Xem chi tiết tài liệu và kiểm tra trạng thái xử lý AI (`processing_status`).

#### `POST /api/v1/documents/{document_id}/propose-public`
- **Mô tả:** Sinh viên gửi đề xuất chia sẻ tài liệu cá nhân lên thư viện công khai.

#### `DELETE /api/v1/documents/{document_id}`
- **Mô tả:** Xóa tài liệu cá nhân (Soft delete).

---

### 2.4. Phân hệ Trợ lý AI (AI Learning Assistant)

#### `POST /api/v1/chat/conversations`
- **Mô tả:** Khởi tạo phiên trò chuyện học tập mới.
- **Request Body:**
  ```json
  {
    "title": "Hỏi đáp về Cây Cân Bằng AVL",
    "learning_mode": "document",
    "document_id": 45,
    "course_id": 12
  }
  ```

#### `GET /api/v1/chat/conversations`
- **Mô tả:** Lấy danh sách các phiên trò chuyện của sinh viên hiện tại.

#### `POST /api/v1/chat/messages`
- **Mô tả:** Gửi câu hỏi cho AI và nhận câu trả lời có trích dẫn nguồn RAG.
- **Request Body:**
  ```json
  {
    "conversation_id": 88,
    "question": "Thuật toán xoay kép trái-phải được thực hiện khi nào?"
  }
  ```
- **Response `200 OK`:**
  ```json
  {
    "success": true,
    "data": {
      "message_id": 340,
      "sender_type": "assistant",
      "content": "Phép xoay kép Trái-Phải (LR Rotation) được thực hiện khi một nút con bên trái bị mất cân bằng do việc chèn thêm một phần tử vào cây con bên phải của nó...",
      "is_document_based": 1,
      "citations": [
        {
          "document_id": 45,
          "document_title": "Giao_trinh_DSA_Chuong_3.pdf",
          "page_number": 28,
          "chunk_id": 412,
          "similarity": 0.88
        }
      ]
    }
  }
  ```

#### `POST /api/v1/ai/summarize`
- **Mô tả:** Yêu cầu AI tóm tắt nội dung chính của tài liệu đã chọn.
- **Request Body:** `{ "document_id": 45 }`

---

### 2.5. Phân hệ Đánh giá & Ôn tập (Smart Quiz & Flashcards)

#### `POST /api/v1/quizzes/generate`
- **Mô tả:** Yêu cầu AI sinh bộ đề thi trắc nghiệm từ tài liệu hoặc chủ đề.
- **Request Body:**
  ```json
  {
    "source_type": "document",
    "source_document_id": 45,
    "title": "Trắc nghiệm Cây AVL - Chương 3",
    "total_questions": 10,
    "difficulty_level": "medium",
    "duration_minutes": 15
  }
  ```

#### `POST /api/v1/quizzes/{quiz_id}/submit`
- **Mô tả:** Nộp bài làm trắc nghiệm để chấm điểm tự động.
- **Request Body:**
  ```json
  {
    "time_spent_seconds": 540,
    "answers": [
      { "question_id": 501, "selected_option": "B" },
      { "question_id": 502, "selected_option": "A" }
    ]
  }
  ```
- **Response `200 OK`:**
  ```json
  {
    "success": true,
    "data": {
      "attempt_id": 92,
      "score": 90.00,
      "total_correct": 9,
      "total_questions": 10,
      "detailed_results": [
        {
          "question_id": 501,
          "is_correct": true,
          "correct_option": "B",
          "explanation": "Đúng, vì hệ số cân bằng của cây AVL chỉ nhận giá trị trong tập {-1, 0, 1}."
        }
      ]
    }
  }
  ```

#### `POST /api/v1/flashcards/generate`
- **Mô tả:** Tự động trích xuất các cặp thuật ngữ - khái niệm từ tài liệu để tạo bộ Flashcard.

#### `POST /api/v1/flashcards/{card_id}/review`
- **Mô tả:** Ghi nhận đánh giá ôn tập thẻ theo thuật toán SM-2 (`rating`: `again`, `hard`, `good`, `easy`).

---

### 2.6. Phân hệ Năng suất & Kế hoạch (Productivity)

#### `GET /api/v1/tasks` & `POST /api/v1/tasks`
- **Mô tả:** Quản lý danh sách nhiệm vụ, bài tập, deadline học tập.

#### `POST /api/v1/pomodoro/sessions`
- **Mô tả:** Lưu lại kết quả phiên bấm giờ Pomodoro sau khi hoàn tất.
- **Request Body:**
  ```json
  {
    "task_id": 12,
    "course_id": 5,
    "session_type": "pomodoro_focus",
    "duration_minutes": 25,
    "actual_minutes": 25,
    "status": "completed"
  }
  ```

---

### 2.7. Phân hệ Tích hợp & Quản trị Admin (Integrations & Admin)

#### `GET /api/v1/integrations/google/auth-url`
- **Mô tả:** Lấy URL xác thực Google OAuth 2.0 cho Google Calendar.

#### `GET /api/v1/admin/dashboard`
- **Mô tả:** Lấy số liệu thống kê tổng quan (User, Docs, Tokens, Errors).
- **Quyền truy cập:** Role `admin`.

#### `GET /api/v1/admin/documents/pending`
- **Mô tả:** Lấy danh sách tài liệu sinh viên đề xuất công khai đang chờ duyệt.

#### `POST /api/v1/admin/documents/{document_id}/approve`
- **Mô tả:** Duyệt tài liệu lên Thư viện công khai.

#### `POST /api/v1/admin/documents/{document_id}/reject`
- **Mô tả:** Từ chối duyệt tài liệu kèm lý do (`rejection_reason`).

---

## 3. Danh mục API Nội bộ AI Microservice (Python FastAPI)

*Các API này chỉ được gọi nội bộ từ PHP Backend, bắt buộc xác thực qua Header `X-Internal-Secret-Key`.*

### `POST /internal/v1/documents/process`
- **Mô tả:** Kích hoạt luồng trích xuất văn bản, chunking và sinh vector embedding tài liệu.
- **Request Payload:**
  ```json
  {
    "document_id": 45,
    "file_path": "/var/www/storage/documents/101/uuid-file.pdf",
    "file_type": "pdf",
    "user_id": 101,
    "visibility": "private"
  }
  ```

### `POST /internal/v1/rag-query`
- **Mô tả:** Thực hiện tìm kiếm ngữ nghĩa trên ChromaDB và sinh câu trả lời RAG có trích dẫn.
- **Request Payload:**
  ```json
  {
    "question": "Độ phức tạp tìm kiếm trên cây AVL là bao nhiêu?",
    "document_ids": [45, 48],
    "learning_mode": "document",
    "top_k": 5,
    "similarity_threshold": 0.65
  }
  ```

### `POST /internal/v1/generate-quiz`
- **Mô tả:** Gọi Gemini sinh bộ câu hỏi trắc nghiệm JSON theo Structured Output.
- **Request Payload:**
  ```json
  {
    "source_type": "document",
    "document_ids": [45],
    "total_questions": 10,
    "difficulty": "medium"
  }
  ```
