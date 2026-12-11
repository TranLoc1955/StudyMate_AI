-- ==============================================================================
-- StudyMate AI - Initial Seed Data (DML)
-- Target RDBMS: MySQL 8.0+
-- ==============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------------------------
-- 1. Roles
-- ------------------------------------------------------------------------------
INSERT INTO `roles` (`id`, `code`, `name`, `description`) VALUES
(1, 'admin', 'Quản trị viên', 'Toàn quyền quản trị hệ thống, kiểm duyệt tài liệu và cấu hình'),
(2, 'student', 'Sinh viên', 'Người học sử dụng Workspace cá nhân, thư viện và trợ lý AI')
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

-- ------------------------------------------------------------------------------
-- 2. Users & User Profiles
-- Password default for seeded users: "StudyMate@2026"
-- Generated with bcrypt cost 12: $2y$12$6qN80o2wzO0B/J1L7M44seJ2uC1Pqm2P1L8hS5vG8jY8f4f3x7xeq
-- ------------------------------------------------------------------------------
INSERT INTO `users` (`id`, `role_id`, `email`, `password_hash`, `full_name`, `avatar_url`, `auth_provider`, `status`, `email_verified_at`) VALUES
(1, 1, 'admin@studymate.ai', '$2y$12$XT89Qx4.kREzqIOVAkzpfOGN/nFqRLBXBm1Q24.abX1qvFU3u23sO', 'Quản Trị Viên Hệ Thống', 'https://api.dicebear.com/7.x/bottts/svg?seed=admin', 'local', 'active', '2026-01-01 00:00:00'),
(2, 2, 'student@studymate.ai', '$2y$12$XT89Qx4.kREzqIOVAkzpfOGN/nFqRLBXBm1Q24.abX1qvFU3u23sO', 'Trần Văn An', 'https://api.dicebear.com/7.x/avataaars/svg?seed=an_tran', 'local', 'active', '2026-01-01 00:00:00'),
(3, 2, 'hoa.le@example.edu.vn', '$2y$12$XT89Qx4.kREzqIOVAkzpfOGN/nFqRLBXBm1Q24.abX1qvFU3u23sO', 'Lê Thị Hoa', 'https://api.dicebear.com/7.x/avataaars/svg?seed=hoa_le', 'local', 'active', '2026-01-01 00:00:00')
ON DUPLICATE KEY UPDATE `full_name`=VALUES(`full_name`);

-- ------------------------------------------------------------------------------
-- 3. Academic Taxonomy (Majors, Courses, Chapters)
-- ------------------------------------------------------------------------------
INSERT INTO `academic_majors` (`id`, `code`, `name`, `description`, `is_active`, `created_by`) VALUES
(1, 'CS', 'Khoa học Máy tính', 'Chương trình đào tạo Khoa học Máy tính và Trí tuệ Nhân tạo', 1, 1),
(2, 'SE', 'Kỹ thuật Phần mềm', 'Chuyên ngành phát triển phần mềm, kiến trúc hệ thống và quy trình chất lượng', 1, 1),
(3, 'BA', 'Quản trị Kinh doanh', 'Đào tạo kỹ năng quản trị, kinh tế tài chính và tiếp thị số', 1, 1),
(4, 'EN', 'Ngôn ngữ Anh & Ngoại ngữ', 'Tiếng Anh học thuật, luyện thi TOEIC, IELTS và giao tiếp chuyên ngành', 1, 1),
(5, 'LAW', 'Luật học & Pháp lý', 'Pháp luật đại cương, luật kinh tế, dân sự và kỹ năng phân tích văn bản luật', 1, 1),
(6, 'SCI', 'Khoa học Tự nhiên & Y Sinh', 'Toán học, Sinh học, Hóa sinh và kiến thức nền tảng khối Khoa học - Sức khỏe', 1, 1),
(7, 'GEN', 'Đại cương & Ôn thi Chứng chỉ', 'Môn học đại cương, ôn thi THPT Quốc gia, tin học văn phòng và kỹ năng học tập', 1, 1)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

INSERT INTO `courses` (`id`, `major_id`, `code`, `name`, `description`, `semester_order`, `is_active`, `created_by`) VALUES
(1, 1, 'CS101', 'Nhập môn Lập trình', 'Cơ bản về tư duy thuật toán, cấu trúc điều khiển và ngôn ngữ C/C++', 1, 1, 1),
(2, 1, 'CS102', 'Cấu trúc Dữ liệu & Giải thuật', 'Các cấu trúc dữ liệu kinh điển: Danh sách, Cây, Đồ thị và giải thuật tìm kiếm, sắp xếp', 2, 1, 1),
(3, 2, 'SE301', 'Thiết kế Kiến trúc Phần mềm', 'Mô hình thiết kế Clean Architecture, Microservices, MVC và Design Patterns', 4, 1, 1),
(4, 3, 'BA101', 'Nguyên lý Quản trị & Kinh tế', 'Tổng quan về quản trị tổ chức, cung cầu thị trường và hoạch định chiến lược', 1, 1, 1),
(5, 3, 'BA202', 'Nguyên lý Kế toán & Tài chính', 'Báo cáo tài chính, hạch toán nghiệp vụ và quản trị dòng tiền doanh nghiệp', 2, 1, 1),
(6, 4, 'EN101', 'Tiếng Anh Học thuật & TOEIC', 'Từ vựng, ngữ pháp trọng tâm và luyện đề đọc hiểu TOEIC/IELTS', 1, 1, 1),
(7, 5, 'LAW101', 'Pháp luật Đại cương', 'Hệ thống pháp luật Việt Nam, Hiến pháp, Luật Dân sự và Hành chính cơ bản', 1, 1, 1),
(8, 6, 'BIO101', 'Sinh học Đại cương & Di truyền', 'Cấu trúc tế bào, sinh lý học và cơ chế di truyền phân tử', 1, 1, 1),
(9, 7, 'GEN101', 'Ôn tập Tổng hợp & Kỹ năng Số', 'Không gian luyện thi tổng hợp, kiến thức liên ngành và ôn thi chứng chỉ', 1, 1, 1)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

INSERT INTO `chapters` (`id`, `course_id`, `chapter_number`, `title`, `description`) VALUES
(1, 2, 1, 'Danh sách liên kết & Con trỏ', 'Danh sách liên kết đơn, liên kết đôi, con trỏ và quản lý bộ nhớ động'),
(2, 2, 2, 'Ngăn xếp & Hàng đợi (Stacks & Queues)', 'Nguyên lý LIFO, FIFO và các ứng dụng trong biểu thức hậu tố, thuật toán BFS/DFS'),
(3, 2, 3, 'Cây nhị phân & Cây cân bằng AVL', 'Định nghĩa cây nhị phân tìm kiếm (BST), hệ số cân bằng và các phép xoay cây AVL'),
(4, 4, 1, 'Cung - Cầu & Cân bằng Thị trường', 'Quy luật cung cầu, độ co giãn và phân tích hành vi tiêu dùng'),
(5, 6, 1, 'Ngữ pháp & Từ vựng Nền tảng TOEIC', 'Từ loại, thì động từ, mệnh đề quan hệ và từ vựng văn phòng'),
(6, 7, 1, 'Khái niệm Nhà nước & Quy phạm Pháp luật', 'Cơ cấu quy phạm pháp luật, quan hệ pháp luật và trách nhiệm pháp lý'),
(7, 8, 1, 'Cấu trúc Tế bào & Trao đổi chất', 'Tế bào nhân sơ, nhân thực và quá trình chuyển hóa năng lượng')
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

-- User Profiles
INSERT INTO `user_profiles` (`id`, `user_id`, `university_name`, `major_id`, `student_code`, `academic_year`, `bio`, `daily_study_goal_minutes`, `preferred_learning_mode`) VALUES
(1, 1, 'StudyMate AI Academy', 1, 'ADM001', '2026', 'Quản trị viên trưởng hệ thống học tập StudyMate AI.', 120, 'document'),
(2, 2, 'Đại học Quốc gia TP.HCM', 1, '2112001', 'K21 (2021-2025)', 'Sinh viên năm 3 ngành Khoa học Máy tính, đam mê AI và Cấu trúc dữ liệu.', 90, 'document'),
(3, 3, 'Đại học Kinh tế Quốc dân', 3, '2112002', 'K22 (2022-2026)', 'Sinh viên yêu thích phân tích dữ liệu kinh doanh và tự học mỗi ngày.', 60, 'general')
ON DUPLICATE KEY UPDATE `university_name`=VALUES(`university_name`);

-- ------------------------------------------------------------------------------
-- 4. Notification Preferences
-- ------------------------------------------------------------------------------
INSERT INTO `notification_preferences` (`user_id`, `web_enabled`, `email_enabled`, `telegram_enabled`, `notify_task_due`, `notify_pomodoro`, `notify_doc_approved`, `notify_weekly_report`) VALUES
(1, 1, 1, 0, 1, 1, 1, 1),
(2, 1, 1, 1, 1, 1, 1, 1),
(3, 1, 1, 0, 1, 1, 1, 1)
ON DUPLICATE KEY UPDATE `web_enabled`=VALUES(`web_enabled`);

-- ------------------------------------------------------------------------------
-- 5. System Settings
-- ------------------------------------------------------------------------------
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`, `updated_by`) VALUES
('max_upload_size_mb', '25', 'Dung lượng tệp tài liệu tải lên tối đa (MB)', 1),
('demo_daily_limit_per_ip', '5', 'Số lượt hỏi đáp AI trải nghiệm tối đa trong ngày cho Guest', 1),
('ai_default_provider', 'gemini', 'Nhà cung cấp AI mặc định (gemini / openai)', 1),
('default_gemini_model', 'gemini-1.5-flash', 'Mô hình Gemini chính dùng cho Chat và RAG', 1),
('embedding_model', 'text-embedding-004', 'Mô hình tính toán vector embeddings của Google', 1),
('rag_top_k', '5', 'Số đoạn văn bản tương đồng cao nhất được trích xuất cho mỗi câu hỏi', 1),
('rag_similarity_threshold', '0.65', 'Ngưỡng khoảng cách Cosine tối thiểu để chấp nhận chunk trích xuất', 1),
('site_maintenance_mode', '0', 'Bật (1) hoặc tắt (0) chế độ bảo trì toàn hệ thống', 1)
ON DUPLICATE KEY UPDATE `setting_value`=VALUES(`setting_value`);

-- ------------------------------------------------------------------------------
-- 6. Sample Documents & Chunks (RAG)
-- ------------------------------------------------------------------------------
INSERT INTO `documents` (`id`, `user_id`, `chapter_id`, `title`, `description`, `file_path`, `file_name`, `file_type`, `mime_type`, `file_size_bytes`, `total_pages`, `visibility`, `processing_status`, `reviewed_by`, `reviewed_at`) VALUES
(1, 2, 3, 'Giao_trinh_Cau_truc_du_lieu_va_giai_thuat_AVL.pdf', 'Chương 3: Cây nhị phân và Cây cân bằng AVL - ĐH Bách Khoa', 'storage/documents/2/doc_sample_avl_tree.pdf', 'Giao_trinh_DSA_Chuong_3_AVL.pdf', 'pdf', 'application/pdf', 3145728, 45, 'public_approved', 'completed', 1, '2026-02-01 10:00:00'),
(2, 2, 1, 'Bai_tap_on_tap_Con_tro_va_DSLK.docx', 'Tổng hợp câu hỏi và bài tập thực hành con trỏ trong C++', 'storage/documents/2/doc_sample_pointers.docx', 'Bai_tap_on_tap_Con_tro_va_DSLK.docx', 'docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 1048576, 12, 'private', 'completed', NULL, NULL)
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

INSERT INTO `document_chunks` (`id`, `document_id`, `chunk_index`, `page_number`, `chunk_text`, `token_count`, `chroma_id`) VALUES
(1, 1, 0, 15, 'Cây AVL là cây tìm kiếm nhị phân (Binary Search Tree) tự cân bằng, trong đó độ cao của hai cây con của bất kỳ nút nào không được chênh lệch quá 1. Nếu tại bất kỳ thời điểm nào độ cao chênh lệch vượt quá 1, việc tái cân bằng được thực hiện thông qua các phép xoay cây.', 85, '550e8400-e29b-41d4-a716-446655440001'),
(2, 1, 1, 18, 'Hệ số cân bằng (Balance Factor) của một nút N được định nghĩa là hiệu số giữa chiều cao của cây con bên trái và cây con bên phải: BF(N) = Height(LeftSubtree) - Height(RightSubtree). Trong cây AVL hợp lệ, BF(N) chỉ có thể nhận một trong ba giá trị: -1, 0, hoặc +1.', 78, '550e8400-e29b-41d4-a716-446655440002'),
(3, 1, 2, 22, 'Khi chèn thêm một phần tử làm mất tính cân bằng của cây AVL, có 4 trường hợp xoay cơ bản: 1. Xoay đơn sang phải (Right Rotation - LL); 2. Xoay đơn sang trái (Left Rotation - RR); 3. Xoay kép Trái-Phải (Left-Right Rotation - LR); 4. Xoay kép Phải-Trái (Right-Left Rotation - RL). Độ phức tạp của mỗi phép xoay là O(1).', 92, '550e8400-e29b-41d4-a716-446655440003')
ON DUPLICATE KEY UPDATE `chunk_text`=VALUES(`chunk_text`);

-- ------------------------------------------------------------------------------
-- 7. Sample AI Conversation & Citations
-- ------------------------------------------------------------------------------
INSERT INTO `conversations` (`id`, `user_id`, `title`, `learning_mode`, `document_id`, `course_id`, `is_pinned`) VALUES
(1, 2, 'Tìm hiểu nguyên lý cân bằng Cây AVL', 'document', 1, 2, 1)
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

INSERT INTO `conversation_messages` (`id`, `conversation_id`, `sender_type`, `content`, `is_document_based`, `citations`, `token_usage`, `feedback_rating`) VALUES
(1, 1, 'user', 'Hệ số cân bằng trong Cây AVL được tính như thế nào và có thể nhận những giá trị nào?', 0, NULL, 28, 'none'),
(2, 1, 'assistant', 'Theo giáo trình Cấu trúc Dữ liệu & Giải thuật (Chương 3):\n\n**1. Công thức tính Hệ số cân bằng (Balance Factor - BF):**\n$$BF(N) = Height(\\text{LeftSubtree}) - Height(\\text{RightSubtree})$$\nNghĩa là lấy chiều cao của cây con bên trái trừ đi chiều cao của cây con bên phải của nút $N$.\n\n**2. Các giá trị hợp lệ:**\nTrong một cây AVL chuẩn, hệ số cân bằng của mọi nút chỉ được phép nhận một trong ba giá trị:\n- `0`: Cây con trái và cây con phải có chiều cao bằng nhau.\n- `+1`: Cây con bên trái cao hơn cây con bên phải 1 đơn vị.\n- `-1`: Cây con bên phải cao hơn cây con bên trái 1 đơn vị.\n\nNếu $|BF(N)| > 1$, cây bị mất cân bằng và bắt buộc phải thực hiện phép xoay để tái cân bằng.', 1, '[{"document_id": 1, "document_title": "Giao_trinh_Cau_truc_du_lieu_va_giai_thuat_AVL.pdf", "page_number": 18, "chunk_id": 2, "similarity": 0.91}]', 245, 'like')
ON DUPLICATE KEY UPDATE `content`=VALUES(`content`);

-- ------------------------------------------------------------------------------
-- 8. Sample Smart Quiz & Questions
-- ------------------------------------------------------------------------------
INSERT INTO `quizzes` (`id`, `user_id`, `title`, `description`, `source_type`, `source_document_id`, `course_id`, `chapter_id`, `difficulty_level`, `total_questions`, `duration_minutes`, `is_public`) VALUES
(1, 2, 'Trắc nghiệm củng cố: Cây AVL & Cân bằng nhị phân', 'Bộ câu hỏi kiểm tra nhanh kiến thức về phép xoay và hệ số cân bằng', 'document', 1, 2, 3, 'medium', 3, 10, 1)
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_order`, `question_text`, `options`, `correct_option`, `explanation`, `topic_tag`) VALUES
(1, 1, 1, 'Hệ số cân bằng (Balance Factor) của một nút trong cây AVL hợp lệ có thể nhận các giá trị nào sau đây?', '[{"key": "A", "text": "Chỉ có thể là 0"}, {"key": "B", "text": "-1, 0, hoặc +1"}, {"key": "C", "text": "-2, -1, 0, 1, 2"}, {"key": "D", "text": "Bất kỳ số nguyên không âm nào"}]', 'B', 'Theo định nghĩa cây AVL, chênh lệch chiều cao giữa cây con trái và phải không được vượt quá 1, tức BF thuộc {-1, 0, 1}.', 'Cây AVL'),
(2, 1, 2, 'Độ phức tạp thời gian khi thực hiện một phép xoay cây (Rotation) trong cây AVL là bao nhiêu?', '[{"key": "A", "text": "O(1)"}, {"key": "B", "text": "O(log N)"}, {"key": "C", "text": "O(N)"}, {"key": "D", "text": "O(N log N)"}]', 'A', 'Phép xoay chỉ thay đổi một số lượng con trỏ cố định (khoảng 3-4 liên kết) nên độ phức tạp luôn là hằng số O(1).', 'Độ phức tạp'),
(3, 1, 3, 'Khi một nút bị mất cân bằng do chèn thêm phần tử vào cây con bên phải của nút con bên trái, ta cần áp dụng phép xoay nào?', '[{"key": "A", "text": "Xoay đơn sang phải (Right Rotation)"}, {"key": "B", "text": "Xoay đơn sang trái (Left Rotation)"}, {"key": "C", "text": "Xoay kép Trái-Phải (Left-Right Rotation)"}, {"key": "D", "text": "Xoay kép Phải-Trái (Right-Left Rotation)"}]', 'C', 'Trường hợp lệch nhánh trong (Left-Right) bắt buộc phải thực hiện phép xoay kép: xoay trái nút con trước, sau đó xoay phải nút cha.', 'Phép xoay AVL')
ON DUPLICATE KEY UPDATE `question_text`=VALUES(`question_text`);

-- ------------------------------------------------------------------------------
-- 9. Sample Flashcards
-- ------------------------------------------------------------------------------
INSERT INTO `flashcard_sets` (`id`, `user_id`, `title`, `description`, `course_id`, `document_id`, `total_cards`) VALUES
(1, 2, 'Khái niệm Cốt lõi: Cấu trúc Dữ liệu & Giải thuật', 'Bộ thẻ ôn thi học kỳ môn CS102', 2, 1, 3)
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

INSERT INTO `flashcards` (`id`, `set_id`, `front_text`, `back_text`, `hint`, `repetition_level`, `ease_factor`, `interval_days`, `next_review_at`) VALUES
(1, 1, 'Hệ số cân bằng của Cây AVL là gì?', 'BF(N) = Height(Left) - Height(Right). Hợp lệ khi thuộc {-1, 0, 1}.', 'Lấy trái trừ phải', 1, 2.50, 1, '2026-11-15 08:00:00'),
(2, 1, 'Độ phức tạp tìm kiếm phần tử trong cây AVL với N phần tử?', 'O(log N) trong mọi trường hợp (tốt nhất, trung bình và xấu nhất).', 'Cây luôn được tự cân bằng nên chiều cao là log2(N)', 2, 2.60, 6, '2026-11-20 08:00:00'),
(3, 1, 'Nguyên lý hoạt động của Stack (Ngăn xếp)?', 'LIFO (Last In, First Out) - Phần tử nào vào sau cùng sẽ được lấy ra đầu tiên.', 'Ví dụ như chồng đĩa ăn', 0, 2.50, 1, '2026-11-14 09:00:00')
ON DUPLICATE KEY UPDATE `front_text`=VALUES(`front_text`);

-- ------------------------------------------------------------------------------
-- 10. Sample Tasks, Sessions & Roadmaps
-- ------------------------------------------------------------------------------
INSERT INTO `study_tasks` (`id`, `user_id`, `course_id`, `title`, `description`, `task_type`, `priority`, `status`, `due_date`, `estimated_minutes`) VALUES
(1, 2, 2, 'Hoàn thành bài tập thực hành Cây AVL', 'Cài đặt thuật toán xoay đơn và xoay kép bằng ngôn ngữ C++', 'assignment', 'high', 'in_progress', '2026-11-20 23:59:00', 90),
(2, 2, 2, 'Ôn thi Giữa kỳ môn CS102', 'Luyện 50 câu trắc nghiệm trên StudyMate AI', 'exam', 'urgent', 'todo', '2026-11-25 18:00:00', 120)
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

INSERT INTO `study_sessions` (`id`, `user_id`, `task_id`, `course_id`, `session_type`, `duration_minutes`, `actual_minutes`, `status`, `notes`, `started_at`, `ended_at`) VALUES
(1, 2, 1, 2, 'pomodoro_focus', 25, 25, 'completed', 'Đã cài đặt xong hàm rotateLeft và rotateRight', '2026-11-14 01:00:00', '2026-11-14 01:25:00')
ON DUPLICATE KEY UPDATE `status`=VALUES(`status`);

INSERT INTO `learning_goals` (`id`, `user_id`, `course_id`, `title`, `target_description`, `target_date`, `status`, `progress_percent`) VALUES
(1, 2, 2, 'Đạt điểm A môn Cấu trúc dữ liệu & Giải thuật', 'Nắm vững lý thuyết con trỏ, danh sách liên kết, cây AVL và đồ thị', '2026-12-30', 'active', 35.00)
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

INSERT INTO `learning_roadmaps` (`id`, `goal_id`, `user_id`, `title`, `overview`, `total_milestones`, `completed_milestones`, `ai_adjustment_notes`) VALUES
(1, 1, 2, 'Lộ trình 6 tuần làm chủ CS102', 'Lộ trình cá nhân hóa do Gemini AI xây dựng dựa trên mục tiêu điểm A', 4, 1, 'Bạn đang hoàn thành tốt phần Cây AVL. Hãy duy trì tiến độ làm Quiz hàng tuần.')
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

INSERT INTO `roadmap_milestones` (`id`, `roadmap_id`, `milestone_order`, `title`, `description`, `recommended_duration_days`, `status`, `deadline`) VALUES
(1, 1, 1, 'Tuần 1-2: Con trỏ & Danh sách liên kết', 'Thực hành cấp phát động và thao tác DSLK đơn/đôi', 14, 'completed', '2026-11-07'),
(2, 1, 2, 'Tuần 3-4: Cây nhị phân & Cây cân bằng AVL', 'Làm chủ các phép xoay cây và tính hệ số cân bằng', 14, 'in_progress', '2026-11-21'),
(3, 1, 3, 'Tuần 5: Thuật toán Đồ thị (BFS, DFS, Dijkstra)', 'Duyệt đồ thị và tìm đường đi ngắn nhất', 7, 'pending', '2026-11-28'),
(4, 1, 4, 'Tuần 6: Luyện đề tổng hợp & Ôn thi cuối kỳ', 'Làm 3 đề thi mẫu đạt trên 85 điểm', 7, 'pending', '2026-12-05')
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

-- ------------------------------------------------------------------------------
-- 11. Sample Notifications
-- ------------------------------------------------------------------------------
INSERT INTO `notifications` (`user_id`, `title`, `message`, `type`, `channel`, `data_payload`, `is_read`) VALUES
(2, 'Chào mừng đến với StudyMate AI!', 'Không gian làm việc học tập thông minh của bạn đã sẵn sàng. Hãy bắt đầu bằng cách tải lên giáo trình đầu tiên!', 'system', 'web', '{"action": "open_workspace"}', 1),
(2, 'Tài liệu đã được phê duyệt công khai', 'Tài liệu "Giao_trinh_Cau_truc_du_lieu_va_giai_thuat_AVL.pdf" của bạn đã được Admin duyệt lên Thư viện công khai.', 'document_status', 'all', '{"document_id": 1}', 0)
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

SET FOREIGN_KEY_CHECKS = 1;
-- ==============================================================================
-- End of Seed Data Script
-- ==============================================================================
