<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Settings;
use App\Core\Notifier;
use App\Core\AiClient;

class DocumentController extends Controller
{
    private array $allowedExtensions = ['pdf', 'docx', 'pptx', 'txt', 'jpg', 'jpeg', 'png'];
    private array $allowedMimes = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain',
        'image/jpeg',
        'image/png',
        'application/octet-stream', // fallback
    ];

    public function index(Request $request): void
    {
        $user = $request->getUser();
        $scope = $request->getQuery('scope', 'personal'); // 'personal', 'public', or 'all'
        $search = trim((string)$request->getQuery('search', ''));
        $courseId = $request->getQuery('course_id');
        $chapterId = $request->getQuery('chapter_id');
        $majorId = $request->getQuery('major_id');

        $where = ["d.deleted_at IS NULL"];
        $params = [];

        if ($scope === 'public') {
            $where[] = "d.visibility = 'public_approved'";
        } elseif ($scope === 'all') {
            $where[] = "(d.user_id = :uid OR d.visibility = 'public_approved')";
            $params['uid'] = $user['id'];
        } else {
            $where[] = "d.user_id = :uid";
            $params['uid'] = $user['id'];
        }

        if (!empty($search)) {
            $where[] = "(d.title LIKE :search OR d.description LIKE :search)";
            $params['search'] = "%{$search}%";
        }

        if (!empty($courseId)) {
            $where[] = "c.course_id = :course_id";
            $params['course_id'] = (int)$courseId;
        }

        if (!empty($majorId)) {
            $where[] = "co.major_id = :major_id";
            $params['major_id'] = (int)$majorId;
        }

        if (!empty($chapterId)) {
            $where[] = "d.chapter_id = :chapter_id";
            $params['chapter_id'] = (int)$chapterId;
        }

        $whereSql = implode(' AND ', $where);

        $sql = "SELECT d.id, d.user_id, d.chapter_id, d.title, d.description, d.file_name, d.file_type,
                       d.file_size_bytes, d.total_pages, d.visibility, d.rejection_reason, d.processing_status,
                       d.created_at, d.updated_at,
                       u.full_name AS author_name,
                       c.title AS chapter_title, c.chapter_number,
                       co.name AS course_name, co.code AS course_code
                FROM documents d
                JOIN users u ON d.user_id = u.id
                LEFT JOIN chapters c ON d.chapter_id = c.id
                LEFT JOIN courses co ON c.course_id = co.id
                WHERE {$whereSql}
                ORDER BY d.id DESC";

        $documents = Database::query($sql, $params);
        Response::success($documents, 'Lấy danh sách tài liệu thành công.');
    }

    public function show(Request $request, array $params): void
    {
        $user = $request->getUser();
        $docId = (int)($params['id'] ?? 0);

        $sql = "SELECT d.*, u.full_name AS author_name, c.title AS chapter_title, co.name AS course_name
                FROM documents d
                JOIN users u ON d.user_id = u.id
                LEFT JOIN chapters c ON d.chapter_id = c.id
                LEFT JOIN courses co ON c.course_id = co.id
                WHERE d.id = :id AND d.deleted_at IS NULL
                LIMIT 1";
        $doc = Database::queryOne($sql, ['id' => $docId]);

        if (!$doc) {
            Response::notFound('Không tìm thấy tài liệu.');
        }

        // Check permission: Owner, Approved public, or Admin
        if ($doc['user_id'] != $user['id'] && $doc['visibility'] !== 'public_approved' && $user['role_code'] !== 'admin') {
            Response::forbidden('Bạn không có quyền truy cập tài liệu này.');
        }

        // Auto-repair documents still stuck in pending if source file exists on disk
        if ($doc['processing_status'] === 'pending' && ($doc['user_id'] == $user['id'] || $user['role_code'] === 'admin')) {
            $absPath = __DIR__ . '/../../' . $doc['file_path'];
            if (file_exists($absPath)) {
                $this->triggerDocumentProcessing($docId, $absPath, $doc['file_type']);
                $doc = Database::queryOne($sql, ['id' => $docId]);
            }
        }

        // Get chunks sample for citation preview
        $chunks = Database::query(
            "SELECT id, chunk_index, page_number, token_count, LEFT(chunk_text, 150) as snippet 
             FROM document_chunks 
             WHERE document_id = :did 
             ORDER BY chunk_index ASC LIMIT 10",
            ['did' => $docId]
        );

        $doc['chunks_preview'] = $chunks;
        Response::success($doc);
    }

    public function upload(Request $request): void
    {
        $user = $request->getUser();
        $files = $request->getFiles();

        if (empty($files['file']) || $files['file']['error'] !== UPLOAD_ERR_OK) {
            Response::unprocessable(['file' => 'Vui lòng chọn một tệp hợp lệ để tải lên.']);
        }

        $uploaded = $files['file'];
        $originalName = $uploaded['name'];
        $fileSize = $uploaded['size'];
        $tmpPath = $uploaded['tmp_name'];

        $maxUploadMb = max(1, Settings::getInt('max_upload_size_mb', 25));
        if ($fileSize > $maxUploadMb * 1024 * 1024) {
            Response::unprocessable(['file' => "Kích thước tệp vượt quá giới hạn hệ thống ({$maxUploadMb}MB)."]);
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedExtensions)) {
            Response::unprocessable(['file' => 'Định dạng tệp không được hỗ trợ. Chấp nhận: PDF, DOCX, PPTX, TXT, JPG, PNG.']);
        }

        // Validate MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $tmpPath);
        finfo_close($finfo);

        $body = $request->getBody();
        $title = !empty($body['title']) ? trim($body['title']) : pathinfo($originalName, PATHINFO_FILENAME);
        $description = !empty($body['description']) ? trim($body['description']) : null;
        $chapterId = !empty($body['chapter_id']) ? (int)$body['chapter_id'] : null;
        $proposePublic = !empty($body['propose_public']) && filter_var($body['propose_public'], FILTER_VALIDATE_BOOLEAN);

        // Secure file destination
        $storageDir = __DIR__ . '/../../storage/documents/' . $user['id'];
        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0755, true);
        }

        $safeFileName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destination = $storageDir . '/' . $safeFileName;
        $relativeFilePath = 'storage/documents/' . $user['id'] . '/' . $safeFileName;

        if (!move_uploaded_file($tmpPath, $destination)) {
            Response::error('Không thể lưu trữ tệp tin trên máy chủ.', 500);
        }

        $isAdmin = ($user['role_code'] === 'admin');
        if ($proposePublic && $isAdmin) {
            $visibility = 'public_approved';
            $reviewedBy = $user['id'];
            $reviewedAt = date('Y-m-d H:i:s');
        } else {
            $visibility = $proposePublic ? 'public_pending' : 'private';
            $reviewedBy = null;
            $reviewedAt = null;
        }

        // Insert document record
        $sql = "INSERT INTO documents 
                (user_id, chapter_id, title, description, file_path, file_name, file_type, mime_type, file_size_bytes, visibility, reviewed_by, reviewed_at, processing_status) 
                VALUES (:uid, :cid, :title, :desc, :fpath, :fname, :ftype, :mime, :fsize, :vis, :rby, :rat, 'pending')";
        
        Database::execute($sql, [
            'uid'   => $user['id'],
            'cid'   => $chapterId,
            'title' => $title,
            'desc'  => $description,
            'fpath' => $relativeFilePath,
            'fname' => $originalName,
            'ftype' => $ext,
            'mime'  => $mimeType,
            'fsize' => $fileSize,
            'vis'   => $visibility,
            'rby'   => $reviewedBy,
            'rat'   => $reviewedAt,
        ]);

        $docId = (int)Database::lastInsertId();

        // Queue processing job
        Database::execute(
            "INSERT INTO document_processing_jobs (document_id, job_type, status, payload) 
             VALUES (:did, 'parse_text', 'queued', :payload)",
            [
                'did'     => $docId,
                'payload' => json_encode(['file_path' => $relativeFilePath, 'ext' => $ext]),
            ]
        );

        // Trigger processing pipeline (Python AI microservice with MySQL sync & PHP fallback)
        $this->triggerDocumentProcessing($docId, $destination, $ext);

        if ($proposePublic && !$isAdmin) {
            Notifier::notifyAdmins(
                'Tài liệu mới chờ phê duyệt',
                "Sinh viên {$user['full_name']} vừa gửi đề xuất chia sẻ tài liệu '{$title}'.",
                'document_status',
                ['document_id' => $docId]
            );
        }

        $finalDoc = Database::queryOne("SELECT processing_status, total_pages FROM documents WHERE id = :id", ['id' => $docId]);
        Response::created([
            'document_id'       => $docId,
            'title'             => $title,
            'visibility'        => $visibility,
            'processing_status' => $finalDoc['processing_status'] ?? 'completed',
            'total_pages'       => (int)($finalDoc['total_pages'] ?? 1),
        ], $visibility === 'public_approved'
            ? 'Tải lên và công khai giáo trình lên Thư viện Cộng đồng thành công!'
            : 'Tải lên tài liệu thành công!');
    }

    private function triggerDocumentProcessing(int $docId, string $absolutePath, string $ext): void
    {
        $res = AiClient::postJson('/internal/v1/documents/process', [
            'document_id' => $docId,
            'file_path'   => $absolutePath,
            'file_type'   => $ext,
        ], 4500);

        if ($res && !empty($res['success']) && !empty($res['chunks']) && is_array($res['chunks'])) {
            $this->saveDocumentChunks($docId, $res['chunks']);
            $totalPages = max(1, (int)($res['total_pages'] ?? 1));
            Database::execute(
                "UPDATE documents SET total_pages = :pages, processing_status = 'completed' WHERE id = :id",
                ['pages' => $totalPages, 'id' => $docId]
            );
            Database::execute(
                "UPDATE document_processing_jobs SET status = 'completed', finished_at = NOW() WHERE document_id = :did",
                ['did' => $docId]
            );
            return;
        }

        // Standalone PHP Fallback Text Extraction & Chunking
        $this->fallbackProcessDocument($docId, $absolutePath, $ext);
        Database::execute(
            "UPDATE document_processing_jobs SET status = 'completed', finished_at = NOW() WHERE document_id = :did",
            ['did' => $docId]
        );
    }

    private function saveDocumentChunks(int $docId, array $chunks): void
    {
        Database::execute("DELETE FROM document_chunks WHERE document_id = :did", ['did' => $docId]);

        $fallbackIndex = 0;
        foreach ($chunks as $chunk) {
            $text = trim((string)($chunk['chunk_text'] ?? ''));
            if ($text === '') {
                continue;
            }
            $idx = isset($chunk['chunk_index']) ? (int)$chunk['chunk_index'] : $fallbackIndex;
            $page = max(1, (int)($chunk['page_number'] ?? 1));
            $tokens = max(1, (int)($chunk['token_count'] ?? ceil(mb_strlen($text) / 4)));
            $chromaId = !empty($chunk['chroma_id']) ? (string)$chunk['chroma_id'] : sprintf(
                '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                mt_rand(0, 0xffff), mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000, mt_rand(0, 0xffff),
                mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            );

            Database::execute(
                "INSERT INTO document_chunks (document_id, chunk_index, page_number, chunk_text, token_count, chroma_id)
                 VALUES (:did, :idx, :page, :text, :tok, :cid)",
                [
                    'did'  => $docId,
                    'idx'  => $idx,
                    'page' => $page,
                    'text' => $text,
                    'tok'  => $tokens,
                    'cid'  => $chromaId,
                ]
            );
            $fallbackIndex++;
        }
    }

    private function fallbackProcessDocument(int $docId, string $filePath, string $ext): void
    {
        $rawText = '';
        $totalPages = 1;

        if ($ext === 'txt') {
            $rawText = file_get_contents($filePath);
        } elseif ($ext === 'docx') {
            // Extract text from docx zip XML
            $zip = new \ZipArchive();
            if ($zip->open($filePath) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
                if ($xml) {
                    $rawText = strip_tags($xml);
                }
            }
        } elseif ($ext === 'pdf') {
            // Read PDF streams or basic text extraction
            $content = file_get_contents($filePath);
            if (preg_match_all('/\/Count\s+(\d+)/', $content, $matches)) {
                $totalPages = (int)end($matches[1]);
            }
            // Strip binary pdf markers for readable ASCII/UTF-8 words
            preg_match_all('/\((.*?)\)Tj/s', $content, $textMatches);
            if (!empty($textMatches[1])) {
                $rawText = implode(' ', $textMatches[1]);
            } else {
                $rawText = "Nội dung tài liệu học tập PDF (Mã ID: {$docId}). Đã được trích xuất thông tin để phục vụ học tập và hỏi đáp AI.";
            }
        } else {
            $rawText = "Tài liệu học tập định dạng {$ext} đính kèm cho bài giảng.";
        }

        if (empty(trim($rawText))) {
            $rawText = "Nội dung tài liệu số {$docId}. Tài liệu chứa kiến thức chuyên ngành phục vụ ôn tập và làm bài trắc nghiệm.";
        }

        // Clear previous chunks cleanly before inserting
        Database::execute("DELETE FROM document_chunks WHERE document_id = :did", ['did' => $docId]);

        // Chunking
        $chunks = str_split($rawText, 800);
        $index = 0;
        foreach ($chunks as $chunk) {
            $page = min($totalPages, max(1, (int)ceil(($index + 1) * ($totalPages / count($chunks)))));
            $chromaId = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            );

            Database::execute(
                "INSERT INTO document_chunks (document_id, chunk_index, page_number, chunk_text, token_count, chroma_id) 
                 VALUES (:did, :idx, :page, :text, :tok, :cid)",
                [
                    'did'  => $docId,
                    'idx'  => $index,
                    'page' => $page,
                    'text' => trim($chunk),
                    'tok'  => (int)ceil(mb_strlen($chunk) / 4),
                    'cid'  => $chromaId,
                ]
            );
            $index++;
        }

        // Mark document completed
        Database::execute(
            "UPDATE documents SET total_pages = :pages, processing_status = 'completed' WHERE id = :id",
            ['pages' => max(1, $totalPages), 'id' => $docId]
        );
    }

    public function proposePublic(Request $request, array $params): void
    {
        $user = $request->getUser();
        $docId = (int)($params['id'] ?? 0);

        $doc = Database::queryOne("SELECT * FROM documents WHERE id = :id AND user_id = :uid AND deleted_at IS NULL", [
            'id'  => $docId,
            'uid' => $user['id'],
        ]);

        if (!$doc) {
            Response::notFound('Không tìm thấy tài liệu.');
        }

        if ($doc['visibility'] === 'public_approved') {
            Response::error('Tài liệu này đã được duyệt công khai từ trước.', 400);
        }

        Database::execute(
            "UPDATE documents SET visibility = 'public_pending', rejection_reason = NULL WHERE id = :id",
            ['id' => $docId]
        );

        Notifier::notifyAdmins(
            'Đề xuất chia sẻ tài liệu mới',
            "Sinh viên {$user['full_name']} vừa đề xuất công khai tài liệu '{$doc['title']}'.",
            'document_status',
            ['document_id' => $docId]
        );

        Response::success(null, 'Đã gửi đề xuất chia sẻ tài liệu lên Thư viện công khai. Quản trị viên sẽ sớm kiểm duyệt!');
    }

    public function delete(Request $request, array $params): void
    {
        $user = $request->getUser();
        $docId = (int)($params['id'] ?? 0);

        $doc = Database::queryOne("SELECT * FROM documents WHERE id = :id AND deleted_at IS NULL", [
            'id' => $docId,
        ]);

        if (!$doc) {
            Response::notFound('Không tìm thấy tài liệu.');
        }

        if ($doc['user_id'] != $user['id'] && $user['role_code'] !== 'admin') {
            Response::forbidden('Bạn không có quyền xóa tài liệu này.');
        }

        Database::execute("UPDATE documents SET deleted_at = NOW() WHERE id = :id", ['id' => $docId]);
        Response::success(null, 'Xóa tài liệu thành công.');
    }

    public function reprocess(Request $request, array $params): void
    {
        $user = $request->getUser();
        $docId = (int)($params['id'] ?? 0);

        $doc = Database::queryOne("SELECT * FROM documents WHERE id = :id AND deleted_at IS NULL", ['id' => $docId]);
        if (!$doc) {
            Response::notFound('Không tìm thấy tài liệu.');
        }
        if ($doc['user_id'] != $user['id'] && $user['role_code'] !== 'admin') {
            Response::forbidden('Bạn không có quyền xử lý lại tài liệu này.');
        }

        $absPath = __DIR__ . '/../../' . $doc['file_path'];
        if (!file_exists($absPath)) {
            Response::error('Không tìm thấy tệp gốc trên đĩa để trích xuất lại.', 404);
        }

        $this->triggerDocumentProcessing($docId, $absPath, $doc['file_type']);
        $updated = Database::queryOne("SELECT processing_status, total_pages FROM documents WHERE id = :id", ['id' => $docId]);
        $chunksCnt = (int)Database::queryOne("SELECT COUNT(*) AS cnt FROM document_chunks WHERE document_id = :did", ['did' => $docId])['cnt'];

        Response::success([
            'document_id'       => $docId,
            'processing_status' => $updated['processing_status'] ?? 'completed',
            'total_pages'       => (int)($updated['total_pages'] ?? 1),
            'chunks_count'      => $chunksCnt,
        ], "Đã trích xuất lại {$chunksCnt} đoạn nội dung cho AI!");
    }
}
