# 02. ĐẶC TẢ YÊU CẦU CHỨC NĂNG & PHI CHỨC NĂNG
## (FUNCTIONAL & NON-FUNCTIONAL REQUIREMENTS)
## Dự án: StudyMate AI

---

## 1. Yêu cầu chức năng chi tiết (Functional Requirements - FR)

### Module M01: Public Website
| Mã yêu cầu | Tên chức năng | Tác nhân (Actor) | Mức ưu tiên | Mô tả nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- |
| **FR-M01-01** | Landing Page Showcase | Guest, Student, Admin | Must-Have | Hiển thị giao diện trang chủ chuyên nghiệp: Giá trị cốt lõi, Slogan, Demo tính năng trực quan, bảng so sánh và FAQ. |
| **FR-M01-02** | Giới thiệu tính năng (Product Features) | Guest | Must-Have | Giới thiệu chi tiết 3 chế độ AI, Smart Quiz, Flashcard ngắt quãng, Study Planner và Quản lý tài liệu. |
| **FR-M01-03** | AI Demo giới hạn (Interactive Demo) | Guest | Must-Have | Cho phép người dùng trải nghiệm hỏi đáp với AI (tối đa 5 câu hỏi/ngày dựa theo địa chỉ IP hoặc session cookie) mà không cần đăng nhập. Không hỗ trợ upload tài liệu cá nhân ở chế độ này. |
| **FR-M01-04** | Điều hướng Đăng ký / Đăng nhập | Guest | Must-Have | Nút kêu gọi hành động (CTA) chuyển hướng mượt mà đến trang xác thực. |

---

### Module M02: Authentication & Authorization
| Mã yêu cầu | Tên chức năng | Tác nhân | Mức ưu tiên | Mô tả nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- |
| **FR-M02-01** | Đăng ký tài khoản (Local Register) | Guest | Must-Have | Đăng ký bằng Email, Họ tên, Mật khẩu. Mật khẩu phải mã hóa `bcrypt` (cost $\ge 12$). Gửi email xác thực tài khoản. |
| **FR-M02-02** | Đăng nhập hệ thống (Local Login) | Guest, Student, Admin | Must-Have | Đăng nhập bằng Email và Password. Xác thực phân quyền, cấp Access Token/Session Token an toàn với cờ `HttpOnly`, `SameSite=Strict`. |
| **FR-M02-03** | Đăng nhập Google (Google OAuth 2.0) | Guest, Student | Should-Have | Cho phép đăng nhập một chạm với tài khoản Google. Tự động liên kết tài khoản nếu email đã tồn tại hoặc tạo tài khoản mới với role Student. |
| **FR-M02-04** | Quên mật khẩu & Đặt lại mật khẩu | Guest, Student, Admin | Must-Have | Nhập email nhận mã/đường dẫn đặt lại mật khẩu với token ngẫu nhiên an toàn, có hiệu lực trong 15 phút. |
| **FR-M02-05** | Quản lý phiên & Đăng xuất | Student, Admin | Must-Have | Hủy phiên đăng nhập, vô hiệu hóa token tương ứng. Hỗ trợ đăng xuất khỏi tất cả các thiết bị khi đổi mật khẩu. |
| **FR-M02-06** | Phân quyền dựa trên vai trò (RBAC) | System | Must-Have | Phân quyền 2 vai trò chính: Student (không gian cá nhân) và Admin (quản trị toàn hệ thống). Guest bị chặn truy cập tất cả API nội bộ. |

---

### Module M03: Student Workspace
| Mã yêu cầu | Tên chức năng | Tác nhân | Mức ưu tiên | Mô tả nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- |
| **FR-M03-01** | Dashboard cá nhân hóa | Student | Must-Have | Bảng điều khiển hiển thị: Tổng số giờ học trong tuần, số tài liệu đã tải lên, nhiệm vụ sắp tới hạn (Deadlines), bài quiz gần nhất và widget Pomodoro nhanh. |
| **FR-M03-02** | Quản lý thông tin tài khoản | Student | Must-Have | Cập nhật họ tên, ảnh đại diện (avatar), thay đổi mật khẩu hiện tại. |
| **FR-M03-03** | Quản lý hồ sơ học tập (Academic Profile) | Student | Must-Have | Chọn Trường Đại học, Chuyên ngành học (thuộc danh mục hệ thống), Khóa học/Năm học, mục tiêu số phút học mỗi ngày. |
| **FR-M03-04** | Cài đặt cá nhân & Giao diện | Student | Should-Have | Tùy chỉnh chế độ học mặc định (General, Doc-based, Tutor), cấu hình nhận thông báo. |
| **FR-M03-05** | Tổng quan tiến độ học tập (Progress Overview) | Student | Must-Have | Biểu đồ cột thể hiện thời gian học từng ngày trong tuần và tỷ lệ hoàn thành mục tiêu học tập. |

---

### Module M04: Knowledge Library & Document Processing Engine
| Mã yêu cầu | Tên chức năng | Tác nhân | Mức ưu tiên | Mô tả nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- |
| **FR-M04-01** | Cấu trúc phân loại tri thức 4 cấp | Student, Admin | Must-Have | Phân cấp: Ngành học (Major) $\rightarrow$ Môn học (Course) $\rightarrow$ Chương mục (Chapter) $\rightarrow$ Tài liệu (Document). |
| **FR-M04-02** | Thư viện tài liệu cá nhân (Personal Library) | Student | Must-Have | Lưu trữ tài liệu do chính sinh viên tải lên. Dữ liệu được bảo vệ riêng tư 100%, sinh viên khác và admin không thể tùy tiện đọc nội dung. |
| **FR-M04-03** | Thư viện tài liệu công khai (Public Library) | Student, Admin | Must-Have | Kho tài liệu dùng chung được phân loại theo ngành và môn học. Tất cả sinh viên đều có thể tìm kiếm, đọc và dùng để hỏi đáp AI. |
| **FR-M04-04** | Tải lên tài liệu đa định dạng (Multi-format Upload) | Student, Admin | Must-Have | Hỗ trợ định dạng: PDF, DOCX, PPTX, TXT, JPG, JPEG, PNG. Dung lượng tối đa: 25MB/file. Kiểm tra MIME type nghiêm ngặt. |
| **FR-M04-05** | Trình xem tài liệu tích hợp (Document Viewer) | Student, Admin | Must-Have | Tích hợp trình đọc văn bản/PDF trực tiếp trên giao diện trình duyệt mà không cần tải về máy. |
| **FR-M04-06** | Đề xuất chia sẻ tài liệu công khai | Student | Must-Have | Sinh viên có thể gửi yêu cầu công khai một tài liệu cá nhân lên thư viện chung. Tài liệu chuyển trạng thái sang `public_pending`. |
| **FR-M04-07** | Quy trình phê duyệt tài liệu công khai | Admin | Must-Have | Admin xem nội dung đề xuất, duyệt (`public_approved`) hoặc từ chối kèm lý do (`public_rejected`). |
| **FR-M04-08** | Xử lý tài liệu & Tạo Vector Embeddings | System (FastAPI) | Must-Have | Trích xuất văn bản từ file (OCR nếu là ảnh), phân đoạn văn bản thành các chunks (kích thước ~800 tokens, overlap ~150 tokens), tính vector qua Gemini Embedding, lưu metadata vào MySQL và vector vào ChromaDB. |
| **FR-M04-09** | Theo dõi trạng thái xử lý (Processing Tracker) | Student | Must-Have | Hiển thị trạng thái tài liệu: `pending` $\rightarrow$ `parsing` $\rightarrow$ `chunking` $\rightarrow$ `embedding` $\rightarrow$ `completed` / `failed`. |

---

### Module M05: AI Learning Assistant
| Mã yêu cầu | Tên chức năng | Tác nhân | Mức ưu tiên | Mô tả nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- |
| **FR-M05-01** | Chế độ 1: General Learning Mode | Student | Must-Have | Trò chuyện, giải đáp thắc mắc khoa học, lập trình, ngôn ngữ và kiến thức tổng quát sử dụng LLM nền tảng. |
| **FR-M05-02** | Chế độ 2: Document-based Learning Mode (RAG) | Student | Must-Have | Hỏi đáp chuyên sâu dựa trên 1 hoặc nhiều tài liệu được chọn. Tìm kiếm ngữ nghĩa trong ChromaDB, ghép context và trả lời kèm số trang, tên tài liệu. |
| **FR-M05-03** | Chế độ 3: Exercise Tutor Mode | Student | Must-Have | Đóng vai trò gia sư sư phạm: Không giải hộ trực tiếp mà gợi ý từng bước tư duy (Socratic method), phân tích lỗi sai và đưa ra ví dụ tương tự. |
| **FR-M05-04** | Tóm tắt tài liệu tự động (Doc Summarizer) | Student | Must-Have | Tóm tắt tài liệu thành các mục chính: Tóm tắt tổng quan, Khái niệm quan trọng (Key concepts), Câu hỏi cốt lõi để ôn tập. |
| **FR-M05-05** | Giải thích thuật ngữ & Khái niệm khó | Student | Must-Have | Highlight văn bản trong viewer hoặc yêu cầu AI giải thích lại thuật ngữ theo phong cách "ELI5" (Explain Like I'm 5) hoặc "Chuyên gia". |
| **FR-M05-06** | Trích dẫn nguồn tài liệu chuẩn xác (Citations) | Student | Must-Have | Phản hồi của AI ở chế độ Document phải đính kèm danh sách thẻ trích dẫn: Tên file tài liệu, số trang cụ thể, đoạn trích dẫn gốc. |
| **FR-M05-07** | Phân biệt nguồn tri thức (Source Attribution) | Student | Must-Have | Đánh dấu rõ ràng đoạn nào được trích xuất từ tài liệu đã cung cấp, đoạn nào là kiến thức bổ trợ mở rộng của mô hình AI. |
| **FR-M05-08** | Quản lý lịch sử hội thoại | Student | Must-Have | Lưu trữ toàn bộ phiên chat theo thời gian thực. Hỗ trợ tạo cuộc trò chuyện mới, xem lại phiên cũ, đổi tên và xóa hội thoại. |

---

### Module M06: Smart Quiz & Flashcards
| Mã yêu cầu | Tên chức năng | Tác nhân | Mức ưu tiên | Mô tả nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- |
| **FR-M06-01** | Tạo bài trắc nghiệm tự động bằng AI | Student | Must-Have | Sinh viên chọn nguồn tài liệu hoặc nhập chủ đề; chọn số câu (5, 10, 20, 30); chọn độ khó (Dễ, Trung bình, Khó, Tổng hợp); AI tự động sinh đề thi trắc nghiệm 4 lựa chọn (A, B, C, D) kèm đáp án chuẩn. |
| **FR-M06-02** | Thiết lập thời gian & Làm bài Quiz | Student | Must-Have | Thiết lập đếm ngược thời gian làm bài, giao diện làm bài trực quan, đánh dấu câu chưa làm, tự động nộp bài khi hết giờ. |
| **FR-M06-03** | Chấm điểm tự động & Giải thích chi tiết | Student | Must-Have | Chấm điểm ngay lập tức, hiển thị giải thích chi tiết cho từng phương án, chỉ rõ tại sao câu được chọn là đúng hoặc sai. |
| **FR-M06-04** | Lưu trữ lịch sử & Đánh giá năng lực | Student | Must-Have | Lưu điểm số, thời gian làm bài, chi tiết đáp án của từng lần thi. Thống kê tỷ lệ chính xác theo từng thẻ chủ đề (Topic Tag). |
| **FR-M06-05** | Tạo bộ Flashcard thông minh bằng AI | Student | Must-Have | Tự động trích xuất các cặp thuật ngữ - định nghĩa hoặc câu hỏi - trả lời từ tài liệu đã chọn để tạo Flashcard Set. |
| **FR-M06-06** | Ôn tập Flashcard ngắt quãng (Spaced Repetition) | Student | Must-Have | Ứng dụng thuật toán lặp lại ngắt quãng (dựa trên thuật toán SuperMemo SM-2): Đánh giá 4 mức độ nhớ (Again, Hard, Good, Easy) để tự động tính thời điểm ôn lại tiếp theo (`next_review_at`). |

---

### Module M07: Study Productivity
| Mã yêu cầu | Tên chức năng | Tác nhân | Mức ưu tiên | Mô tả nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- |
| **FR-M07-01** | Quản lý nhiệm vụ học tập (Study Planner) | Student | Must-Have | Tạo, sửa, xóa, đánh dấu hoàn thành nhiệm vụ: Phân loại (Bài tập, Lịch thi, Đọc sách, Ôn tập), mức độ ưu tiên, ngày hết hạn. |
| **FR-M07-02** | Ghi chú học tập thông minh (Study Notes) | Student | Must-Have | Trình soạn thảo Markdown trực quan hỗ trợ lưu ghi chú học tập cá nhân, gắn thẻ môn học, chương mục và tài liệu liên quan. |
| **FR-M07-03** | Đồng hồ Pomodoro tập trung (Pomodoro Timer) | Student | Must-Have | Bộ đếm thời gian Pomodoro chuẩn: 25 phút tập trung, 5 phút nghỉ ngắn, 15 phút nghỉ dài sau 4 chu kỳ. Âm thanh chuông báo kết thúc phiên. |
| **FR-M07-04** | Ghi nhận phiên học tập (Study Sessions Log) | Student | Must-Have | Tự động ghi lại thời gian học thực tế sau mỗi phiên Pomodoro, liên kết với nhiệm vụ đang làm để phục vụ thống kê phân tích. |

---

### Module M08: AI Personalization & Analytics
| Mã yêu cầu | Tên chức năng | Tác nhân | Mức ưu tiên | Mô tả nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- |
| **FR-M08-01** | Phân tích học tập (Learning Analytics) | Student | Must-Have | Thống kê tổng số giờ học, phân bổ thời gian theo môn học, số lượng bài trắc nghiệm đã hoàn thành. |
| **FR-M08-02** | Nhận diện điểm mạnh & lỗ hổng kiến thức | Student | Must-Have | Phân tích dữ liệu làm Quiz để chỉ ra danh sách các chủ đề/khái niệm học sinh hay chọn sai (Weak topics) và các chủ đề đã nắm vững (Strong topics). |
| **FR-M08-03** | Thiết lập mục tiêu học tập (Learning Goals) | Student | Must-Have | Thiết lập mục tiêu ngắn hạn hoặc dài hạn (Ví dụ: "Đạt điểm 9 môn Cấu trúc dữ liệu trước ngày 20/12"). |
| **FR-M08-04** | Tạo lộ trình học tập bằng AI (AI Study Roadmap) | Student | Must-Have | AI phân tích mục tiêu và thời hạn của sinh viên để phân bổ thành các cột mốc (Milestones) và nhiệm vụ cụ thể theo từng tuần/ngày. |
| **FR-M08-05** | Đề xuất điều chỉnh lộ trình học | Student | Should-Have | Khi sinh viên chậm tiến độ hoặc làm bài quiz điểm thấp, AI tự động gợi ý điều chỉnh lộ trình (thêm buổi ôn tập, dãn ngày deadline). |
| **FR-M08-06** | Báo cáo học tập định kỳ (Learning Report) | Student | Should-Have | Xuất báo cáo tóm tắt hiệu quả học tập hàng tuần/tháng kèm nhận xét động viên và lời khuyên từ AI Assistant. |

---

### Module M09: Integration & Notification Engine
| Mã yêu cầu | Tên chức năng | Tác nhân | Mức ưu tiên | Mô tả nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- |
| **FR-M09-01** | Kết nối Google Calendar OAuth 2.0 | Student | Should-Have | Cho phép sinh viên liên kết tài khoản Google Calendar với quyền hạn đọc/ghi sự kiện lịch. |
| **FR-M09-02** | Đồng bộ lịch học hai chiều (2-Way Calendar Sync) | Student, System | Should-Have | Nhiệm vụ/Lịch thi tạo trên StudyMate AI tự động đồng bộ sang Google Calendar. Sự kiện thay đổi trên Google Calendar được phản ánh ngược lại hệ thống. |
| **FR-M09-03** | Trung tâm thông báo trên Website (In-app Center) | Student, Admin | Must-Have | Hộp thư thông báo nội bộ: Cảnh báo deadline sắp tới, kết quả duyệt tài liệu, báo cáo học tập định kỳ. |
| **FR-M09-04** | Gửi thông báo qua Email (Transactional Email) | Student | Should-Have | Gửi email xác thực, email khôi phục mật khẩu và thông báo nhắc nhở quan trọng qua giao thức SMTP. |
| **FR-M09-05** | Tích hợp thông báo qua Telegram Bot | Student | Should-Have | Liên kết tài khoản Telegram qua mã kích hoạt. Bot tự động gửi tin nhắn nhắc nhở deadline và báo cáo tổng kết ngày. |
| **FR-M09-06** | Cấu hình kênh thông báo (Preferences) | Student | Must-Have | Cho phép sinh viên bật/tắt nhận thông báo linh hoạt trên từng kênh (Web, Email, Telegram). |

---

### Module M10: Admin Management & System Governance
| Mã yêu cầu | Tên chức năng | Tác nhân | Mức ưu tiên | Mô tả nghiệp vụ |
| :--- | :--- | :--- | :--- | :--- |
| **FR-M10-01** | Dashboard quản trị tổng quan | Admin | Must-Have | Thống kê số lượng sinh viên hoạt động, số tài liệu mới tải lên, tổng token AI đã tiêu thụ trong tháng, biểu đồ lỗi hệ thống. |
| **FR-M10-02** | Quản lý người dùng (User Management) | Admin | Must-Have | Danh sách người dùng, trạng thái kích hoạt, khóa/mở khóa tài khoản (Ban/Unban), xem vai trò. Không xem được mật khẩu hoặc tin nhắn riêng. |
| **FR-M10-03** | Quản lý danh mục học thuật (Academic Taxonomy) | Admin | Must-Have | Quản lý danh sách Ngành học (Majors), Môn học (Courses), Chương mục (Chapters). Thêm, sửa, vô hiệu hóa danh mục. |
| **FR-M10-04** | Quản lý và duyệt tài liệu công khai | Admin | Must-Have | Danh sách tài liệu sinh viên đề xuất công khai (`public_pending`). Admin xem trước tài liệu, duyệt hoặc từ chối kèm lý do. |
| **FR-M10-05** | Giám sát chi phí & Hạn ngạch AI (AI Usage Logs) | Admin | Must-Have | Nhật ký chi tiết mỗi lượt gọi AI: User ID, Feature, AI Model, Prompt Tokens, Completion Tokens, Độ trễ (Latency ms), Trạng thái thành công/lỗi. |
| **FR-M10-06** | Quản lý nhật ký hệ thống (System & Audit Logs) | Admin | Must-Have | Ghi nhận IP, User Agent, hành động nhạy cảm (Đăng nhập sai nhiều lần, đổi quyền, duyệt tài liệu, xóa dữ liệu). |
| **FR-M10-07** | Cấu hình tham số hệ thống (System Settings) | Admin | Must-Have | Cấu hình dung lượng file tối đa, số lượt demo cho Guest, API rate limits, model AI mặc định. |

---

## 2. Yêu cầu phi chức năng (Non-Functional Requirements - NFR)

### 2.1. Hiệu năng & Khả năng đáp ứng (Performance & Scalability)
- **NFR-PERF-01:** Thời gian tải trang tĩnh ban đầu (First Contentful Paint) của Landing Page $\le 1.2$ giây trên mạng băng thông rộng tiêu chuẩn.
- **NFR-PERF-02:** Thời gian phản hồi API nghiệp vụ thông thường (PHP Backend) $\le 200\text{ms}$ ở phân vị 95th (p95).
- **NFR-PERF-03:** Thời gian bắt đầu sinh phản hồi AI (Time to First Token) cho câu hỏi RAG $\le 2.5$ giây; tổng thời gian hoàn tất trả lời $\le 8$ giây cho văn bản thông thường.
- **NFR-PERF-04:** Xử lý bất đồng bộ (Asynchronous Processing) cho việc trích xuất văn bản và tạo vector embeddings tài liệu; không chặn (non-blocking) luồng thao tác của người dùng.

### 2.2. Tính khả dụng & Độ tin cậy (Availability & Reliability)
- **NFR-AVAIL-01:** Độ sẵn sàng của hệ thống đạt tối thiểu 99.5% thời gian hoạt động (uptime).
- **NFR-AVAIL-02:** Tự động khôi phục hoặc ghi log chi tiết khi dịch vụ ngoài (Gemini API, Google Calendar) gặp sự cố mạng hoặc quá tải (Rate limit HTTP 429), có cơ chế Exponential Backoff Retry.

### 2.3. Tính bảo mật & Riêng tư (Security & Data Privacy)
- **NFR-SEC-01:** Mật khẩu người dùng bắt buộc mã hóa bằng thuật toán `bcrypt` với cost factor $\ge 12$. Tuyệt đối không lưu mật khẩu dạng plaintext.
- **NFR-SEC-02:** Chống lại các lỗ hổng bảo mật phổ biến theo chuẩn OWASP Top 10:
  - *SQL Injection:* 100% truy vấn CSDL bắt buộc sử dụng PDO Prepared Statements có ràng buộc tham số (parameter binding).
  - *Cross-Site Scripting (XSS):* Làm sạch (sanitize) và mã hóa ký tự HTML (`htmlspecialchars`) tất cả dữ liệu đầu ra hiển thị trên giao diện.
  - *Cross-Site Request Forgery (CSRF):* Sử dụng CSRF Token cho toàn bộ các form POST/PUT/DELETE trên PHP MVC.
- **NFR-SEC-03:** Phân quyền và cô lập dữ liệu người dùng tuyệt đối (Multi-tenant Privacy): Sinh viên A không bao giờ có thể truy cập hoặc tìm kiếm được tài liệu, ghi chú hoặc tin nhắn của Sinh viên B thông qua thao tác sửa ID (IDOR prevention).
- **NFR-SEC-04:** Mã hóa khóa bí mật: Các Access Token, Refresh Token của Google Calendar phải được mã hóa trước khi lưu vào CSDL (thuật toán AES-256-CBC với secret key nằm ngoài source code trong file môi trường `.env`).

### 2.4. Khả năng tương thích & Giao diện (Compatibility & Usability)
- **NFR-USE-01:** Giao diện người dùng thuần HTML5/CSS3 tương thích hoàn hảo trên các trình duyệt hiện đại phổ biến: Google Chrome, Mozilla Firefox, Microsoft Edge, Safari.
- **NFR-USE-02:** Thiết kế đáp ứng đa thiết bị (Responsive Web Design) hoạt động trơn tru trên Desktop (độ phân giải $\ge 1280\text{px}$), Tablet ($\ge 768\text{px}$) và Mobile ($\ge 375\text{px}$).
- **NFR-USE-03:** Tuân thủ tiêu chuẩn trải nghiệm người dùng học tập: font chữ dễ đọc, tương phản màu sắc đạt chuẩn WCAG 2.1 AA.
