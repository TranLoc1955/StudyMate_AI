<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;

class NotificationController extends Controller
{
    public function index(Request $request): void
    {
        $user = $request->getUser();

        $notifications = Database::query(
            "SELECT * FROM notifications WHERE user_id = :uid ORDER BY is_read ASC, id DESC LIMIT 30",
            ['uid' => $user['id']]
        );

        $unreadCount = Database::queryOne(
            "SELECT COUNT(*) as cnt FROM notifications WHERE user_id = :uid AND is_read = 0",
            ['uid' => $user['id']]
        )['cnt'] ?? 0;

        foreach ($notifications as &$n) {
            if (!empty($n['data_payload'])) {
                $n['data_payload'] = json_decode($n['data_payload'], true);
            }
        }

        Response::success([
            'unread_count'  => (int)$unreadCount,
            'notifications' => $notifications,
        ]);
    }

    public function markRead(Request $request, array $params): void
    {
        $user = $request->getUser();
        $notifId = (int)($params['id'] ?? 0);

        Database::execute(
            "UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = :id AND user_id = :uid",
            ['id' => $notifId, 'uid' => $user['id']]
        );

        Response::success(null, 'Đã đánh dấu đã đọc.');
    }

    public function markAllRead(Request $request): void
    {
        $user = $request->getUser();

        Database::execute(
            "UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = :uid AND is_read = 0",
            ['uid' => $user['id']]
        );

        Response::success(null, 'Đã đánh dấu tất cả là đã đọc.');
    }

    public function getPreferences(Request $request): void
    {
        $user = $request->getUser();
        $pref = Database::queryOne("SELECT * FROM notification_preferences WHERE user_id = :uid", ['uid' => $user['id']]);

        if (!$pref) {
            Database::execute("INSERT INTO notification_preferences (user_id) VALUES (:uid)", ['uid' => $user['id']]);
            $pref = Database::queryOne("SELECT * FROM notification_preferences WHERE user_id = :uid", ['uid' => $user['id']]);
        }

        Response::success($pref);
    }

    public function updatePreferences(Request $request): void
    {
        $user = $request->getUser();
        $body = $request->getBody();

        $fields = [];
        $params = ['uid' => $user['id']];

        $allowedKeys = [
            'web_enabled', 'email_enabled', 'telegram_enabled',
            'notify_task_due', 'notify_pomodoro', 'notify_doc_approved', 'notify_weekly_report'
        ];

        foreach ($allowedKeys as $key) {
            if (isset($body[$key])) {
                $fields[] = "`{$key}` = :{$key}";
                $params[$key] = filter_var($body[$key], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            }
        }

        if (!empty($fields)) {
            $sql = "UPDATE notification_preferences SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE user_id = :uid";
            Database::execute($sql, $params);
        }

        $pref = Database::queryOne("SELECT * FROM notification_preferences WHERE user_id = :uid", ['uid' => $user['id']]);
        Response::success($pref, 'Cập nhật cấu hình thông báo thành công.');
    }
}
