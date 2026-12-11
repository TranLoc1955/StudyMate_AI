<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;

class SessionController extends Controller
{
    public function index(Request $request): void
    {
        $user = $request->getUser();
        $sql = "SELECT s.*, t.title AS task_title, c.name AS course_name 
                FROM study_sessions s
                LEFT JOIN study_tasks t ON s.task_id = t.id
                LEFT JOIN courses c ON s.course_id = c.id
                WHERE s.user_id = :uid
                ORDER BY s.id DESC LIMIT 30";

        $sessions = Database::query($sql, ['uid' => $user['id']]);
        Response::success($sessions);
    }

    public function record(Request $request): void
    {
        $user = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'session_type'     => 'required|in:pomodoro_focus,short_break,long_break,free_study',
            'duration_minutes' => 'required|integer',
            'actual_minutes'   => 'required|integer',
        ]);

        $sql = "INSERT INTO study_sessions 
                (user_id, task_id, course_id, session_type, duration_minutes, actual_minutes, status, notes, started_at, ended_at) 
                VALUES (:uid, :tid, :cid, :type, :dur, :act, :status, :notes, :start, NOW())";

        $durationMinutes = (int)$body['duration_minutes'];
        $actualMinutes = (int)$body['actual_minutes'];
        $startTime = date('Y-m-d H:i:s', strtotime("-{$actualMinutes} minutes"));

        Database::execute($sql, [
            'uid'    => $user['id'],
            'tid'    => !empty($body['task_id']) ? (int)$body['task_id'] : null,
            'cid'    => !empty($body['course_id']) ? (int)$body['course_id'] : null,
            'type'   => $body['session_type'],
            'dur'    => $durationMinutes,
            'act'    => $actualMinutes,
            'status' => $body['status'] ?? 'completed',
            'notes'  => $body['notes'] ?? null,
            'start'  => $startTime,
        ]);

        $sessionId = (int)Database::lastInsertId();
        $session = Database::queryOne("SELECT * FROM study_sessions WHERE id = :id", ['id' => $sessionId]);
        Response::created($session, 'Đã ghi nhận phiên tập trung Pomodoro!');
    }
}
