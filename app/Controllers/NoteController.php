<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;

class NoteController extends Controller
{
    public function index(Request $request): void
    {
        $user = $request->getUser();
        $sql = "SELECT n.*, c.name AS course_name, d.title AS document_title 
                FROM study_notes n
                LEFT JOIN courses c ON n.course_id = c.id
                LEFT JOIN documents d ON n.document_id = d.id
                WHERE n.user_id = :uid AND n.deleted_at IS NULL
                ORDER BY n.is_pinned DESC, n.updated_at DESC";

        $notes = Database::query($sql, ['uid' => $user['id']]);
        Response::success($notes);
    }

    public function create(Request $request): void
    {
        $user = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'title'            => 'required|min:1|max:200',
            'content_markdown' => 'required',
        ]);

        $sql = "INSERT INTO study_notes (user_id, course_id, chapter_id, document_id, title, content_markdown, tags, is_pinned) 
                VALUES (:uid, :cid, :chid, :did, :title, :content, :tags, :pinned)";

        Database::execute($sql, [
            'uid'     => $user['id'],
            'cid'     => !empty($body['course_id']) ? (int)$body['course_id'] : null,
            'chid'    => !empty($body['chapter_id']) ? (int)$body['chapter_id'] : null,
            'did'     => !empty($body['document_id']) ? (int)$body['document_id'] : null,
            'title'   => trim($body['title']),
            'content' => $body['content_markdown'],
            'tags'    => $body['tags'] ?? null,
            'pinned'  => !empty($body['is_pinned']) ? 1 : 0,
        ]);

        $noteId = (int)Database::lastInsertId();
        $note = Database::queryOne("SELECT * FROM study_notes WHERE id = :id", ['id' => $noteId]);
        Response::created($note, 'Lưu ghi chú thành công.');
    }

    public function update(Request $request, array $params): void
    {
        $user = $request->getUser();
        $noteId = (int)($params['id'] ?? 0);
        $body = $request->getBody();

        $note = Database::queryOne("SELECT * FROM study_notes WHERE id = :id AND user_id = :uid AND deleted_at IS NULL", [
            'id'  => $noteId,
            'uid' => $user['id'],
        ]);

        if (!$note) {
            Response::notFound('Không tìm thấy ghi chú.');
        }

        $fields = [];
        $sqlParams = ['id' => $noteId, 'uid' => $user['id']];

        if (isset($body['title'])) {
            $fields[] = "`title` = :title";
            $sqlParams['title'] = trim($body['title']);
        }
        if (isset($body['content_markdown'])) {
            $fields[] = "`content_markdown` = :content";
            $sqlParams['content'] = $body['content_markdown'];
        }
        if (array_key_exists('course_id', $body)) {
            $fields[] = "`course_id` = :cid";
            $sqlParams['cid'] = !empty($body['course_id']) ? (int)$body['course_id'] : null;
        }
        if (array_key_exists('document_id', $body)) {
            $fields[] = "`document_id` = :did";
            $sqlParams['did'] = !empty($body['document_id']) ? (int)$body['document_id'] : null;
        }
        if (isset($body['tags'])) {
            $fields[] = "`tags` = :tags";
            $sqlParams['tags'] = $body['tags'];
        }
        if (isset($body['is_pinned'])) {
            $fields[] = "`is_pinned` = :pinned";
            $sqlParams['pinned'] = !empty($body['is_pinned']) ? 1 : 0;
        }

        if (!empty($fields)) {
            $sql = "UPDATE study_notes SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = :id AND user_id = :uid";
            Database::execute($sql, $sqlParams);
        }

        $updated = Database::queryOne("SELECT * FROM study_notes WHERE id = :id", ['id' => $noteId]);
        Response::success($updated, 'Cập nhật ghi chú thành công.');
    }

    public function delete(Request $request, array $params): void
    {
        $user = $request->getUser();
        $noteId = (int)($params['id'] ?? 0);

        Database::execute(
            "UPDATE study_notes SET deleted_at = NOW() WHERE id = :id AND user_id = :uid",
            ['id' => $noteId, 'uid' => $user['id']]
        );

        Response::success(null, 'Đã xóa ghi chú.');
    }
}
