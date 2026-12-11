<?php
namespace App\Core;

class Notifier
{
    public static function send(
        int $userId,
        string $title,
        string $message,
        string $type = 'system',
        array $payload = [],
        string $channel = 'web'
    ): void {
        Database::execute(
            "INSERT INTO notifications (user_id, title, message, type, channel, data_payload)
             VALUES (:uid, :title, :msg, :type, :chan, :payload)",
            [
                'uid'     => $userId,
                'title'   => $title,
                'msg'     => $message,
                'type'    => $type,
                'chan'    => $channel,
                'payload' => !empty($payload) ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null,
            ]
        );
    }

    public static function broadcastToStudents(
        string $title,
        string $message,
        ?int $majorId = null,
        string $type = 'system',
        array $payload = []
    ): int {
        $sql = "SELECT u.id
                FROM users u
                JOIN roles r ON u.role_id = r.id
                LEFT JOIN user_profiles p ON u.id = p.user_id
                WHERE r.code = 'student' AND u.status = 'active' AND u.deleted_at IS NULL";
        $params = [];

        if ($majorId !== null && $majorId > 0) {
            $sql .= " AND p.major_id = :mid";
            $params['mid'] = $majorId;
        }

        $students = Database::query($sql, $params);
        $count = 0;
        foreach ($students as $st) {
            self::send((int)$st['id'], $title, $message, $type, $payload);
            $count++;
        }
        return $count;
    }

    public static function notifyAdmins(
        string $title,
        string $message,
        string $type = 'document_status',
        array $payload = []
    ): void {
        $admins = Database::query(
            "SELECT u.id
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE r.code = 'admin' AND u.status = 'active' AND u.deleted_at IS NULL"
        );
        foreach ($admins as $adm) {
            self::send((int)$adm['id'], $title, $message, $type, $payload);
        }
    }
}
