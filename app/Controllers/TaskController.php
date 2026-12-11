<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;

class TaskController extends Controller
{
    public function index(Request $request): void
    {
        $user = $request->getUser();
        $status = $request->getQuery('status'); // 'todo', 'in_progress', 'completed'

        $where = ["t.user_id = :uid", "t.deleted_at IS NULL"];
        $params = ['uid' => $user['id']];

        if (!empty($status)) {
            $where[] = "t.status = :status";
            $params['status'] = $status;
        }

        $whereSql = implode(' AND ', $where);

        $sql = "SELECT t.*, c.name AS course_name, c.code AS course_code
                FROM study_tasks t
                LEFT JOIN courses c ON t.course_id = c.id
                WHERE {$whereSql}
                ORDER BY 
                    CASE t.priority 
                        WHEN 'urgent' THEN 1 
                        WHEN 'high' THEN 2 
                        WHEN 'medium' THEN 3 
                        WHEN 'low' THEN 4 
                    END ASC,
                    t.due_date ASC, t.id DESC";

        $tasks = Database::query($sql, $params);
        Response::success($tasks);
    }

    public function create(Request $request): void
    {
        $user = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'title'     => 'required|min:2|max:200',
            'task_type' => 'required|in:assignment,exam,reading,revision,personal',
            'priority'  => 'required|in:low,medium,high,urgent',
        ]);

        $sql = "INSERT INTO study_tasks 
                (user_id, course_id, title, description, task_type, priority, status, due_date, estimated_minutes) 
                VALUES (:uid, :cid, :title, :desc, :type, :prio, 'todo', :due, :est)";

        Database::execute($sql, [
            'uid'   => $user['id'],
            'cid'   => !empty($body['course_id']) ? (int)$body['course_id'] : null,
            'title' => trim($body['title']),
            'desc'  => $body['description'] ?? null,
            'type'  => $body['task_type'],
            'prio'  => $body['priority'],
            'due'   => !empty($body['due_date']) ? date('Y-m-d H:i:s', strtotime($body['due_date'])) : null,
            'est'   => !empty($body['estimated_minutes']) ? max(5, (int)$body['estimated_minutes']) : 60,
        ]);

        $taskId = (int)Database::lastInsertId();
        $task = Database::queryOne("SELECT * FROM study_tasks WHERE id = :id", ['id' => $taskId]);
        Response::created($task, 'Tạo nhiệm vụ học tập thành công.');
    }

    public function update(Request $request, array $params): void
    {
        $user = $request->getUser();
        $taskId = (int)($params['id'] ?? 0);
        $body = $request->getBody();

        $task = Database::queryOne("SELECT * FROM study_tasks WHERE id = :id AND user_id = :uid AND deleted_at IS NULL", [
            'id'  => $taskId,
            'uid' => $user['id'],
        ]);

        if (!$task) {
            Response::notFound('Không tìm thấy nhiệm vụ.');
        }

        $fields = [];
        $sqlParams = ['id' => $taskId, 'uid' => $user['id']];

        if (isset($body['title'])) {
            $fields[] = "`title` = :title";
            $sqlParams['title'] = trim($body['title']);
        }
        if (isset($body['description'])) {
            $fields[] = "`description` = :desc";
            $sqlParams['desc'] = $body['description'];
        }
        if (isset($body['course_id'])) {
            $fields[] = "`course_id` = :cid";
            $sqlParams['cid'] = $body['course_id'] ? (int)$body['course_id'] : null;
        }
        if (isset($body['priority']) && in_array($body['priority'], ['low', 'medium', 'high', 'urgent'])) {
            $fields[] = "`priority` = :prio";
            $sqlParams['prio'] = $body['priority'];
        }
        if (isset($body['task_type']) && in_array($body['task_type'], ['assignment', 'exam', 'reading', 'revision', 'personal'])) {
            $fields[] = "`task_type` = :type";
            $sqlParams['type'] = $body['task_type'];
        }
        if (isset($body['status']) && in_array($body['status'], ['todo', 'in_progress', 'completed', 'cancelled'])) {
            $fields[] = "`status` = :status";
            $sqlParams['status'] = $body['status'];
            if ($body['status'] === 'completed') {
                $fields[] = "`completed_at` = NOW()";
            }
        }
        if (isset($body['due_date'])) {
            $fields[] = "`due_date` = :due";
            $sqlParams['due'] = !empty($body['due_date']) ? date('Y-m-d H:i:s', strtotime($body['due_date'])) : null;
        }

        if (!empty($fields)) {
            $sql = "UPDATE study_tasks SET " . implode(', ', $fields) . " WHERE id = :id AND user_id = :uid";
            Database::execute($sql, $sqlParams);
        }

        $updatedTask = Database::queryOne("SELECT * FROM study_tasks WHERE id = :id", ['id' => $taskId]);
        Response::success($updatedTask, 'Cập nhật nhiệm vụ thành công.');
    }

    public function delete(Request $request, array $params): void
    {
        $user = $request->getUser();
        $taskId = (int)($params['id'] ?? 0);

        Database::execute(
            "UPDATE study_tasks SET deleted_at = NOW() WHERE id = :id AND user_id = :uid",
            ['id' => $taskId, 'uid' => $user['id']]
        );

        Response::success(null, 'Đã xóa nhiệm vụ.');
    }
}
