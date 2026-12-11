<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\Notifier;
use App\Core\Settings;

class AdminController extends Controller
{
    public function dashboard(Request $request): void
    {
        $stats = [
            'total_students'  => (int)Database::queryOne("SELECT COUNT(*) as cnt FROM users WHERE role_id = (SELECT id FROM roles WHERE code = 'student') AND deleted_at IS NULL")['cnt'],
            'total_documents' => (int)Database::queryOne("SELECT COUNT(*) as cnt FROM documents WHERE deleted_at IS NULL")['cnt'],
            'pending_docs'    => (int)Database::queryOne("SELECT COUNT(*) as cnt FROM documents WHERE visibility = 'public_pending' AND deleted_at IS NULL")['cnt'],
            'total_quizzes'   => (int)Database::queryOne("SELECT COUNT(*) as cnt FROM quizzes WHERE deleted_at IS NULL")['cnt'],
            'total_tokens'    => (int)Database::queryOne("SELECT COALESCE(SUM(total_tokens), 0) as cnt FROM ai_usage_logs")['cnt'],
            'system_logs_cnt' => (int)Database::queryOne("SELECT COUNT(*) as cnt FROM system_logs")['cnt'],
        ];

        // Recent pending documents
        $pendingDocs = Database::query(
            "SELECT d.id, d.title, d.file_name, d.file_size_bytes, d.file_type, d.created_at,
                    u.full_name as author_name, u.email as author_email,
                    co.code AS course_code, co.name AS course_name, ch.title AS chapter_title
             FROM documents d
             JOIN users u ON d.user_id = u.id
             LEFT JOIN chapters ch ON d.chapter_id = ch.id
             LEFT JOIN courses co ON ch.course_id = co.id
             WHERE d.visibility = 'public_pending' AND d.deleted_at IS NULL
             ORDER BY d.id ASC LIMIT 10"
        );

        // Course engagement across system
        $courseEngagement = Database::query(
            "SELECT co.id, co.code, co.name, m.name AS major_name,
                    (SELECT COUNT(*) FROM documents d JOIN chapters ch ON d.chapter_id = ch.id WHERE ch.course_id = co.id AND d.deleted_at IS NULL) AS docs_count,
                    (SELECT COUNT(*) FROM quizzes q WHERE q.course_id = co.id AND q.deleted_at IS NULL) AS quizzes_count,
                    (SELECT ROUND(COALESCE(AVG(qa.score), 0), 1) FROM quiz_attempts qa JOIN quizzes q ON qa.quiz_id = q.id WHERE q.course_id = co.id) AS avg_score
             FROM courses co
             JOIN academic_majors m ON co.major_id = m.id
             WHERE co.is_active = 1
             ORDER BY co.id ASC"
        );

        // Recent AI usage
        $recentAiUsage = Database::query(
            "SELECT id, feature_name, model_name, total_tokens, latency_ms, status, created_at 
             FROM ai_usage_logs 
             ORDER BY id DESC LIMIT 10"
        );

        Response::success([
            'stats'             => $stats,
            'pending_documents' => $pendingDocs,
            'course_engagement' => $courseEngagement,
            'recent_ai_usage'   => $recentAiUsage,
        ]);
    }

    public function getUsers(Request $request): void
    {
        $search = trim((string)$request->getQuery('search', ''));
        $where = ["u.deleted_at IS NULL"];
        $params = [];

        if (!empty($search)) {
            $where[] = "(u.full_name LIKE :s OR u.email LIKE :s)";
            $params['s'] = "%{$search}%";
        }

        $whereSql = implode(' AND ', $where);

        $sql = "SELECT u.id, u.email, u.full_name, u.avatar_url, u.auth_provider, u.status, u.created_at,
                       r.code AS role_code, r.name AS role_name,
                       p.university_name, p.student_code, p.major_id,
                       m.name AS major_name,
                       (SELECT COUNT(*) FROM documents d WHERE d.user_id = u.id AND d.deleted_at IS NULL) AS docs_count,
                       (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.user_id = u.id) AS quizzes_taken,
                       (SELECT COALESCE(SUM(actual_minutes), 0) FROM study_sessions ss WHERE ss.user_id = u.id) AS study_minutes
                FROM users u
                JOIN roles r ON u.role_id = r.id
                LEFT JOIN user_profiles p ON u.id = p.user_id
                LEFT JOIN academic_majors m ON p.major_id = m.id
                WHERE {$whereSql}
                ORDER BY u.id DESC";

        $users = Database::query($sql, $params);
        Response::success($users);
    }

    public function toggleUserStatus(Request $request, array $params): void
    {
        $admin = $request->getUser();
        $targetId = (int)($params['id'] ?? 0);

        if ($targetId === $admin['id']) {
            Response::error('Bạn không thể tự khóa tài khoản của chính mình.', 400);
        }

        $user = Database::queryOne("SELECT id, status, email FROM users WHERE id = :id", ['id' => $targetId]);
        if (!$user) {
            Response::notFound('Không tìm thấy người dùng.');
        }

        $newStatus = ($user['status'] === 'active') ? 'banned' : 'active';
        Database::execute("UPDATE users SET status = :st WHERE id = :id", ['st' => $newStatus, 'id' => $targetId]);

        Database::execute(
            "INSERT INTO system_logs (user_id, action, ip_address, details) VALUES (:uid, 'USER_STATUS_CHANGE', :ip, :details)",
            [
                'uid'     => $admin['id'],
                'ip'      => $request->getIp(),
                'details' => json_encode(['target_id' => $targetId, 'new_status' => $newStatus]),
            ]
        );

        Response::success(['status' => $newStatus], "Trạng thái tài khoản {$user['email']} đã chuyển sang: {$newStatus}");
    }

    public function getPendingDocuments(Request $request): void
    {
        $sql = "SELECT d.*, u.full_name AS author_name, u.email AS author_email,
                       c.title AS chapter_title, co.name AS course_name
                FROM documents d
                JOIN users u ON d.user_id = u.id
                LEFT JOIN chapters c ON d.chapter_id = c.id
                LEFT JOIN courses co ON c.course_id = co.id
                WHERE d.visibility = 'public_pending' AND d.deleted_at IS NULL
                ORDER BY d.id ASC";

        $docs = Database::query($sql);
        Response::success($docs);
    }

    public function approveDocument(Request $request, array $params): void
    {
        $admin = $request->getUser();
        $docId = (int)($params['id'] ?? 0);

        $doc = Database::queryOne("SELECT * FROM documents WHERE id = :id AND deleted_at IS NULL", ['id' => $docId]);
        if (!$doc) {
            Response::notFound('Không tìm thấy tài liệu.');
        }

        Database::execute(
            "UPDATE documents 
             SET visibility = 'public_approved', reviewed_by = :aid, reviewed_at = NOW(), rejection_reason = NULL 
             WHERE id = :id",
            ['aid' => $admin['id'], 'id' => $docId]
        );

        // Notify author
        Database::execute(
            "INSERT INTO notifications (user_id, title, message, type, channel, data_payload) 
             VALUES (:uid, 'Tài liệu đã được phê duyệt công khai!', :msg, 'document_status', 'all', :payload)",
            [
                'uid'     => $doc['user_id'],
                'msg'     => "Tài liệu '{$doc['title']}' của bạn đã được kiểm duyệt và đưa lên Thư viện công khai thành công.",
                'payload' => json_encode(['document_id' => $docId]),
            ]
        );

        // Audit Log
        Database::execute(
            "INSERT INTO system_logs (user_id, action, ip_address, details) VALUES (:uid, 'DOC_APPROVE', :ip, :details)",
            [
                'uid'     => $admin['id'],
                'ip'      => $request->getIp(),
                'details' => json_encode(['document_id' => $docId, 'title' => $doc['title']]),
            ]
        );

        Response::success(null, 'Phê duyệt tài liệu thành công!');
    }

    public function rejectDocument(Request $request, array $params): void
    {
        $admin = $request->getUser();
        $docId = (int)($params['id'] ?? 0);
        $body = $request->getBody();

        $reason = !empty($body['reason']) ? trim($body['reason']) : 'Nội dung chưa phù hợp với danh mục thư viện công khai.';

        $doc = Database::queryOne("SELECT * FROM documents WHERE id = :id AND deleted_at IS NULL", ['id' => $docId]);
        if (!$doc) {
            Response::notFound('Không tìm thấy tài liệu.');
        }

        Database::execute(
            "UPDATE documents 
             SET visibility = 'public_rejected', reviewed_by = :aid, reviewed_at = NOW(), rejection_reason = :reason 
             WHERE id = :id",
            ['aid' => $admin['id'], 'reason' => $reason, 'id' => $docId]
        );

        // Notify author
        Database::execute(
            "INSERT INTO notifications (user_id, title, message, type, channel, data_payload) 
             VALUES (:uid, 'Tài liệu đề xuất chưa được duyệt', :msg, 'document_status', 'all', :payload)",
            [
                'uid'     => $doc['user_id'],
                'msg'     => "Tài liệu '{$doc['title']}' bị từ chối công khai. Lý do: {$reason}",
                'payload' => json_encode(['document_id' => $docId, 'reason' => $reason]),
            ]
        );

        // Audit Log
        Database::execute(
            "INSERT INTO system_logs (user_id, action, ip_address, details) VALUES (:uid, 'DOC_REJECT', :ip, :details)",
            [
                'uid'     => $admin['id'],
                'ip'      => $request->getIp(),
                'details' => json_encode(['document_id' => $docId, 'reason' => $reason]),
            ]
        );

        Response::success(null, 'Đã từ chối duyệt tài liệu kèm lý do phản hồi cho tác giả.');
    }

    public function getAiUsageLogs(Request $request): void
    {
        $logs = Database::query(
            "SELECT l.*, u.full_name, u.email 
             FROM ai_usage_logs l
             LEFT JOIN users u ON l.user_id = u.id
             ORDER BY l.id DESC LIMIT 50"
        );
        Response::success($logs);
    }

    public function getSystemLogs(Request $request): void
    {
        $logs = Database::query(
            "SELECT l.*, u.full_name, u.email 
             FROM system_logs l
             LEFT JOIN users u ON l.user_id = u.id
             ORDER BY l.id DESC LIMIT 50"
        );
        Response::success($logs);
    }

    public function getSettings(Request $request): void
    {
        $settings = Database::query("SELECT * FROM system_settings ORDER BY setting_key ASC");
        Response::success($settings);
    }

    public function updateSettings(Request $request): void
    {
        $admin = $request->getUser();
        $body = $request->getBody();

        if (is_array($body)) {
            foreach ($body as $key => $val) {
                Database::execute(
                    "UPDATE system_settings SET setting_value = :val, updated_by = :aid, updated_at = NOW() WHERE setting_key = :k",
                    ['val' => (string)$val, 'aid' => $admin['id'], 'k' => $key]
                );
            }
            Settings::clearCache();
            Database::execute(
                "INSERT INTO system_logs (user_id, action, ip_address, details) VALUES (:uid, 'SETTINGS_UPDATE', :ip, :details)",
                [
                    'uid'     => $admin['id'],
                    'ip'      => $request->getIp(),
                    'details' => json_encode($body, JSON_UNESCAPED_UNICODE),
                ]
            );
        }

        $settings = Database::query("SELECT * FROM system_settings ORDER BY setting_key ASC");
        Response::success($settings, 'Cập nhật tham số hệ thống thành công.');
    }

    public function sendAnnouncement(Request $request): void
    {
        $admin = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'title'   => 'required|min:3|max:200',
            'message' => 'required|min:5|max:1000',
        ]);

        $majorId = !empty($body['major_id']) ? (int)$body['major_id'] : null;
        $sentCount = Notifier::broadcastToStudents(
            trim($body['title']),
            trim($body['message']),
            $majorId,
            'system',
            ['sender_id' => $admin['id'], 'major_id' => $majorId]
        );

        Database::execute(
            "INSERT INTO system_logs (user_id, action, ip_address, details) VALUES (:uid, 'ADMIN_ANNOUNCEMENT', :ip, :details)",
            [
                'uid'     => $admin['id'],
                'ip'      => $request->getIp(),
                'details' => json_encode([
                    'title'      => trim($body['title']),
                    'major_id'   => $majorId,
                    'sent_count' => $sentCount,
                ], JSON_UNESCAPED_UNICODE),
            ]
        );

        Response::created([
            'sent_count' => $sentCount,
        ], "Đã gửi thông báo tới {$sentCount} sinh viên!");
    }
}
