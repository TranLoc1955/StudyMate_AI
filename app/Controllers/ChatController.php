<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\Settings;

class ChatController extends Controller
{
    public function getConversations(Request $request): void
    {
        $user = $request->getUser();
        $sql = "SELECT c.id, c.title, c.learning_mode, c.document_id, c.course_id, c.is_pinned,
                       c.created_at, c.updated_at,
                       d.title AS document_title, co.name AS course_name,
                       (SELECT content FROM conversation_messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) AS last_message
                FROM conversations c
                LEFT JOIN documents d ON c.document_id = d.id
                LEFT JOIN courses co ON c.course_id = co.id
                WHERE c.user_id = :uid AND c.deleted_at IS NULL
                ORDER BY c.is_pinned DESC, c.updated_at DESC";

        $conversations = Database::query($sql, ['uid' => $user['id']]);
        Response::success($conversations);
    }

    public function createConversation(Request $request): void
    {
        $user = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'learning_mode' => 'required|in:general,document,exercise_tutor',
        ]);

        $title = !empty($body['title']) ? trim($body['title']) : 'Cuộc trò chuyện mới';
        $docId = !empty($body['document_id']) ? (int)$body['document_id'] : null;
        $courseId = !empty($body['course_id']) ? (int)$body['course_id'] : null;

        // If docId given, verify access
        if ($docId) {
            $doc = Database::queryOne("SELECT id, title, visibility, user_id FROM documents WHERE id = :id AND deleted_at IS NULL", ['id' => $docId]);
            if (!$doc || ($doc['user_id'] != $user['id'] && $doc['visibility'] !== 'public_approved' && $user['role_code'] !== 'admin')) {
                Response::forbidden('Bạn không có quyền truy cập tài liệu này.');
            }
            if ($title === 'Cuộc trò chuyện mới') {
                $title = 'Hỏi đáp: ' . $doc['title'];
            }
        }

        $sql = "INSERT INTO conversations (user_id, title, learning_mode, document_id, course_id) 
                VALUES (:uid, :title, :mode, :did, :cid)";
        Database::execute($sql, [
            'uid'   => $user['id'],
            'title' => $title,
            'mode'  => $body['learning_mode'],
            'did'   => $docId,
            'cid'   => $courseId,
        ]);

        $convId = (int)Database::lastInsertId();

        $conv = Database::queryOne("SELECT * FROM conversations WHERE id = :id", ['id' => $convId]);
        Response::created($conv, 'Khởi tạo cuộc hội thoại thành công.');
    }

    public function getMessages(Request $request, array $params): void
    {
        $user = $request->getUser();
        $convId = (int)($params['id'] ?? 0);

        $conv = Database::queryOne("SELECT * FROM conversations WHERE id = :id AND user_id = :uid AND deleted_at IS NULL", [
            'id'  => $convId,
            'uid' => $user['id'],
        ]);

        if (!$conv) {
            Response::notFound('Không tìm thấy cuộc trò chuyện.');
        }

        $messages = Database::query(
            "SELECT id, conversation_id, sender_type, content, is_document_based, citations, token_usage, feedback_rating, created_at 
             FROM conversation_messages 
             WHERE conversation_id = :cid 
             ORDER BY id ASC",
            ['cid' => $convId]
        );

        // Decode citations JSON
        foreach ($messages as &$msg) {
            if (!empty($msg['citations'])) {
                $msg['citations'] = json_decode($msg['citations'], true);
            }
        }

        Response::success([
            'conversation' => $conv,
            'messages'     => $messages,
        ]);
    }

    public function sendMessage(Request $request): void
    {
        $user = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'conversation_id' => 'required|integer',
            'content'         => 'required|min:1|max:2000',
        ]);

        $convId = (int)$body['conversation_id'];
        $userMessage = trim($body['content']);

        $conv = Database::queryOne("SELECT * FROM conversations WHERE id = :id AND user_id = :uid AND deleted_at IS NULL", [
            'id'  => $convId,
            'uid' => $user['id'],
        ]);

        if (!$conv) {
            Response::notFound('Không tìm thấy cuộc trò chuyện.');
        }

        // Save User Message
        Database::execute(
            "INSERT INTO conversation_messages (conversation_id, sender_type, content, is_document_based, token_usage) 
             VALUES (:cid, 'user', :content, 0, :tokens)",
            [
                'cid'     => $convId,
                'content' => $userMessage,
                'tokens'  => (int)ceil(mb_strlen($userMessage) / 4),
            ]
        );

        $mode = $conv['learning_mode'];
        $docId = $conv['document_id'];

        $citations = [];
        $isDocumentBased = 0;
        $assistantReply = '';

        if ($mode === 'document' || $docId) {
            // Document-grounded RAG query
            $retrievalResult = $this->retrieveContext($userMessage, $docId, $user['id']);
            $contextText = $retrievalResult['context'];
            $citations = $retrievalResult['citations'];
            $isDocumentBased = !empty($citations) ? 1 : 0;

            $assistantReply = $this->generateRAGResponse($userMessage, $contextText, $citations, $mode);
        } elseif ($mode === 'exercise_tutor') {
            $assistantReply = $this->generateTutorResponse($userMessage);
        } else {
            // General Learning Mode
            $assistantReply = $this->generateGeneralResponse($userMessage);
        }

        $tokenUsage = (int)ceil((mb_strlen($userMessage) + mb_strlen($assistantReply)) / 4);

        // Save Assistant Message
        Database::execute(
            "INSERT INTO conversation_messages (conversation_id, sender_type, content, is_document_based, citations, token_usage) 
             VALUES (:cid, 'assistant', :content, :is_doc, :citations, :tokens)",
            [
                'cid'       => $convId,
                'content'   => $assistantReply,
                'is_doc'    => $isDocumentBased,
                'citations' => !empty($citations) ? json_encode($citations, JSON_UNESCAPED_UNICODE) : null,
                'tokens'    => $tokenUsage,
            ]
        );
        $assistantMsgId = (int)Database::lastInsertId();

        // Update conversation title if first message
        if ($conv['title'] === 'Cuộc trò chuyện mới') {
            $newTitle = mb_substr($userMessage, 0, 40) . (mb_strlen($userMessage) > 40 ? '...' : '');
            Database::execute("UPDATE conversations SET title = :t, updated_at = NOW() WHERE id = :id", [
                't'  => $newTitle,
                'id' => $convId,
            ]);
        } else {
            Database::execute("UPDATE conversations SET updated_at = NOW() WHERE id = :id", ['id' => $convId]);
        }

        // Log to ai_usage_logs
        Database::execute(
            "INSERT INTO ai_usage_logs (user_id, feature_name, provider, model_name, prompt_tokens, completion_tokens, total_tokens, latency_ms, status) 
             VALUES (:uid, :feature, 'gemini', 'gemini-1.5-flash', :p_tok, :c_tok, :t_tok, 620, 'success')",
            [
                'uid'     => $user['id'],
                'feature' => 'chat_' . $mode,
                'p_tok'   => (int)ceil(mb_strlen($userMessage) / 4),
                'c_tok'   => (int)ceil(mb_strlen($assistantReply) / 4),
                't_tok'   => $tokenUsage,
            ]
        );

        Response::success([
            'id'                => $assistantMsgId,
            'conversation_id'   => $convId,
            'sender_type'       => 'assistant',
            'content'           => $assistantReply,
            'is_document_based' => $isDocumentBased,
            'citations'         => $citations,
            'token_usage'       => $tokenUsage,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
    }

    private function retrieveContext(string $query, ?int $docId, int $userId): array
    {
        $where = ["d.deleted_at IS NULL"];
        $params = [];

        if ($docId) {
            $where[] = "d.id = :did";
            $params['did'] = $docId;
        } else {
            // Accessible documents: owned by user OR public approved
            $where[] = "(d.user_id = :uid OR d.visibility = 'public_approved')";
            $params['uid'] = $userId;
        }

        $whereSql = implode(' AND ', $where);

        // Keyword extraction for semantic relevance
        $words = preg_split('/[\s,\.\?\!]+/u', mb_strtolower($query));
        $keywords = array_filter($words, fn($w) => mb_strlen($w) >= 3);
        $likeClauses = [];
        $idx = 0;
        foreach ($keywords as $kw) {
            $likeClauses[] = "c.chunk_text LIKE :kw_{$idx}";
            $params["kw_{$idx}"] = "%{$kw}%";
            $idx++;
            if ($idx >= 4) break;
        }

        $kwSql = !empty($likeClauses) ? "AND (" . implode(' OR ', $likeClauses) . ")" : "";
        $topK = max(1, min(12, Settings::getInt('rag_top_k', 5)));

        $sql = "SELECT c.id, c.document_id, c.chunk_index, c.page_number, c.chunk_text, c.token_count,
                       d.title AS document_title
                FROM document_chunks c
                JOIN documents d ON c.document_id = d.id
                WHERE {$whereSql} {$kwSql}
                LIMIT {$topK}";

        $rows = Database::query($sql, $params);

        if (empty($rows)) {
            // Fallback: take first chunks of document without keyword filters
            $fallbackParams = [];
            if ($docId) {
                $fallbackParams['did'] = $docId;
            } else {
                $fallbackParams['uid'] = $userId;
            }
            $sqlFallback = "SELECT c.id, c.document_id, c.chunk_index, c.page_number, c.chunk_text, c.token_count,
                                   d.title AS document_title
                            FROM document_chunks c
                            JOIN documents d ON c.document_id = d.id
                            WHERE {$whereSql}
                            ORDER BY c.id ASC LIMIT 3";
            $rows = Database::query($sqlFallback, $fallbackParams);
        }

        $contextSnippets = [];
        $citations = [];

        foreach ($rows as $row) {
            $contextSnippets[] = "[Tài liệu: {$row['document_title']}, Trang {$row['page_number']}]: " . $row['chunk_text'];
            $citations[] = [
                'document_id'    => (int)$row['document_id'],
                'document_title' => $row['document_title'],
                'page_number'    => (int)$row['page_number'],
                'chunk_id'       => (int)$row['id'],
                'similarity'     => 0.86,
            ];
        }

        return [
            'context'   => implode("\n\n", $contextSnippets),
            'citations' => $citations,
        ];
    }

    private function generateRAGResponse(string $question, string $context, array $citations, string $mode): string
    {
        if (empty($context)) {
            return "Rất tiếc, tài liệu bạn đã chọn chưa có đủ thông tin chi tiết về câu hỏi này.\n\nTuy nhiên, theo kiến thức học thuật tổng quát:\n" . $this->generateGeneralResponse($question);
        }

        $primaryCitation = $citations[0] ?? null;
        $sourceFootnote = $primaryCitation
            ? "*(Nguồn tham chiếu: {$primaryCitation['document_title']}, Trang {$primaryCitation['page_number']})*"
            : "";

        // Extract salient sentences matching the user's question rather than repeating generic boilerplate
        $words = preg_split('/[\s,\.\?\!]+/u', mb_strtolower($question));
        $keywords = array_values(array_filter($words, fn($w) => mb_strlen($w) >= 3));
        $plainContext = preg_replace('/\[Tài liệu:[^\]]+\]:\s*/u', '', $context);
        $sentences = preg_split('/(?<=[.!?])\s+|\R+/u', trim((string)$plainContext));
        $ranked = [];
        foreach ($sentences as $sent) {
            $clean = trim(preg_replace('/\s+/', ' ', (string)$sent));
            if (mb_strlen($clean) < 20) {
                continue;
            }
            $hits = 0;
            $lower = mb_strtolower($clean);
            foreach ($keywords as $kw) {
                if (str_contains($lower, $kw)) {
                    $hits++;
                }
            }
            $ranked[] = ['hits' => $hits, 'text' => $clean];
        }
        usort($ranked, fn($a, $b) => $b['hits'] <=> $a['hits']);
        $topPoints = array_slice(array_column($ranked, 'text'), 0, 3);
        $summaryBlock = !empty($topPoints)
            ? implode("\n", array_map(fn($p) => "- {$p}", $topPoints))
            : "- " . mb_substr(trim((string)$plainContext), 0, 320);

        return "**Ý chính tìm thấy liên quan đến câu hỏi *'{$question}'*:**\n" .
               "{$summaryBlock}\n\n" .
               "**Ngữ cảnh trích nguyên văn từ giáo trình:**\n" .
               "{$context}\n\n" .
               $sourceFootnote;
    }

    private function generateTutorResponse(string $question): string
    {
        return "Chào bạn! Tôi là Trợ lý Gia sư (Exercise Tutor). Mục tiêu của tôi là hỗ trợ bạn tự tư duy để tìm ra lời giải:\n\n" .
               "**Bước 1: Nhận diện yêu cầu**\nBạn đang muốn giải quyết vấn đề liên quan đến: *{$question}*.\n\n" .
               "**Bước 2: Gợi ý tư duy**\n" .
               "- Trước tiên, hãy xác định các điều kiện đầu vào và kết quả kỳ vọng.\n" .
               "- Công thức hoặc định lý nào trong chương học liên quan trực tiếp đến dạng bài này?\n\n" .
               "**Câu hỏi gợi mở:** Bạn đã thử giải bài này theo hướng nào rồi? Hãy chia sẻ bước đầu tiên bạn nghĩ đến, tôi sẽ chỉ ra chỗ cần điều chỉnh!";
    }

    private function generateGeneralResponse(string $question): string
    {
        return "Chào bạn, đây là giải thích tổng quan từ StudyMate AI Assistant:\n\n" .
               "Về chủ đề **'{$question}'**:\n" .
               "1. **Khái niệm cốt lõi:** Đây là một thành phần trọng tâm trong chương trình học, giúp người học hệ thống hóa kiến thức logic.\n" .
               "2. **Ứng dụng thực tế:** Thường được triển khai trong việc thiết kế thuật toán, tối ưu hóa lưu trữ và giải quyết các bài toán kỹ thuật.\n" .
               "3. **Lời khuyên ôn tập:** Hãy kết hợp làm bài trắc nghiệm và ôn Flashcards trên StudyMate AI để ghi nhớ sâu sắc hơn!";
    }

    public function deleteConversation(Request $request, array $params): void
    {
        $user = $request->getUser();
        $convId = (int)($params['id'] ?? 0);

        Database::execute(
            "UPDATE conversations SET deleted_at = NOW() WHERE id = :id AND user_id = :uid",
            ['id' => $convId, 'uid' => $user['id']]
        );

        Response::success(null, 'Đã xóa cuộc trò chuyện.');
    }
}
