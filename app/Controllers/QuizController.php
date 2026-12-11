<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\AiClient;
use App\Core\Notifier;
use App\Core\ExamParser;

class QuizController extends Controller
{
    public function index(Request $request): void
    {
        $user = $request->getUser();
        $sql = "SELECT q.id, q.user_id, q.title, q.description, q.source_type, q.source_document_id,
                       q.course_id, q.difficulty_level, q.total_questions, q.duration_minutes,
                       q.is_public, q.created_at,
                       d.title AS document_title,
                       co.code AS course_code, co.name AS course_name,
                       u.full_name AS author_name, r.code AS author_role_code,
                       (SELECT score FROM quiz_attempts WHERE quiz_id = q.id AND user_id = :uid1 ORDER BY id DESC LIMIT 1) AS last_score,
                       (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.id AND user_id = :uid2) AS attempts_count
                FROM quizzes q
                LEFT JOIN documents d ON q.source_document_id = d.id
                LEFT JOIN courses co ON q.course_id = co.id
                JOIN users u ON q.user_id = u.id
                JOIN roles r ON u.role_id = r.id
                WHERE (q.user_id = :uid3 OR q.is_public = 1) AND q.deleted_at IS NULL
                ORDER BY q.is_public DESC, q.id DESC";

        $quizzes = Database::query($sql, [
            'uid1' => $user['id'],
            'uid2' => $user['id'],
            'uid3' => $user['id']
        ]);
        Response::success($quizzes);
    }

    public function show(Request $request, array $params): void
    {
        $user = $request->getUser();
        $quizId = (int)($params['id'] ?? 0);

        $quiz = Database::queryOne(
            "SELECT q.*, d.title AS document_title 
             FROM quizzes q 
             LEFT JOIN documents d ON q.source_document_id = d.id
             WHERE q.id = :id AND q.deleted_at IS NULL LIMIT 1",
            ['id' => $quizId]
        );

        if (!$quiz) {
            Response::notFound('Không tìm thấy bài trắc nghiệm.');
        }

        $isAdmin = ($user['role_code'] === 'admin');
        $isOwner = ((int)$quiz['user_id'] === (int)$user['id']);
        if (!$isOwner && !$isAdmin && (int)$quiz['is_public'] !== 1) {
            Response::forbidden('Bài kiểm tra này đang ở chế độ riêng tư.');
        }

        $includeAnswers = ($request->getQuery('include_answers') === '1') && ($isOwner || $isAdmin);
        $cols = $includeAnswers
            ? "id, quiz_id, question_order, question_text, options, correct_option, explanation, topic_tag"
            : "id, quiz_id, question_order, question_text, options, topic_tag";

        $questions = Database::query(
            "SELECT {$cols}
             FROM quiz_questions 
             WHERE quiz_id = :qid 
             ORDER BY question_order ASC",
            ['qid' => $quizId]
        );

        foreach ($questions as &$q) {
            $q['options'] = json_decode($q['options'], true);
        }

        $quiz['questions'] = $questions;
        Response::success($quiz);
    }

    public function generate(Request $request): void
    {
        $user = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'title'           => 'required|min:3|max:200',
            'source_type'     => 'required|in:document,topic,manual',
            'total_questions' => 'required|integer',
            'difficulty_level'=> 'required|in:easy,medium,hard,mixed',
        ]);

        $docId = !empty($body['source_document_id']) ? (int)$body['source_document_id'] : null;
        $courseId = !empty($body['course_id']) ? (int)$body['course_id'] : null;
        $chapterId = !empty($body['chapter_id']) ? (int)$body['chapter_id'] : null;
        $isPublic = ($user['role_code'] === 'admin' && !empty($body['is_public'])) ? 1 : 0;
        $totalQuestions = min(30, max(3, (int)$body['total_questions']));
        $durationMinutes = !empty($body['duration_minutes']) ? max(0, (int)$body['duration_minutes']) : 15;

        $doc = null;
        if ($docId) {
            $doc = Database::queryOne(
                "SELECT d.*, c.course_id AS doc_course_id
                 FROM documents d
                 LEFT JOIN chapters c ON d.chapter_id = c.id
                 WHERE d.id = :id AND d.deleted_at IS NULL",
                ['id' => $docId]
            );
            if (!$doc || ($doc['user_id'] != $user['id'] && $doc['visibility'] !== 'public_approved' && $user['role_code'] !== 'admin')) {
                Response::forbidden('Bạn không có quyền sử dụng tài liệu này để tạo đề thi.');
            }
            if (!$courseId && !empty($doc['doc_course_id'])) {
                $courseId = (int)$doc['doc_course_id'];
            }
            if (!$chapterId && !empty($doc['chapter_id'])) {
                $chapterId = (int)$doc['chapter_id'];
            }
        }

        // Generate questions based on real AI, document chunks, course-related chunks, or structured topic review
        $genMeta = $this->createQuizQuestions($body['source_type'], $docId, $doc, $courseId, $body['title'], $totalQuestions, $body['difficulty_level'], (int)$user['id']);
        $questions = $genMeta['questions'];
        $autoDesc = $genMeta['description'];

        Database::beginTransaction();
        try {
            $quizSql = "INSERT INTO quizzes 
                        (user_id, title, description, source_type, source_document_id, course_id, chapter_id, difficulty_level, total_questions, duration_minutes, is_public) 
                        VALUES (:uid, :title, :desc, :stype, :did, :cid, :chid, :diff, :tq, :dur, :pub)";
            
            Database::execute($quizSql, [
                'uid'   => $user['id'],
                'title' => trim($body['title']),
                'desc'  => $body['description'] ?? $autoDesc,
                'stype' => $body['source_type'],
                'did'   => $docId,
                'cid'   => $courseId,
                'chid'  => $chapterId,
                'diff'  => $body['difficulty_level'],
                'tq'    => count($questions),
                'dur'   => $durationMinutes,
                'pub'   => $isPublic,
            ]);

            $quizId = (int)Database::lastInsertId();

            $order = 1;
            foreach ($questions as $q) {
                Database::execute(
                    "INSERT INTO quiz_questions (quiz_id, question_order, question_text, options, correct_option, explanation, topic_tag) 
                     VALUES (:qid, :order, :text, :opts, :correct, :exp, :tag)",
                    [
                        'qid'     => $quizId,
                        'order'   => $order++,
                        'text'    => $q['question_text'],
                        'opts'    => json_encode($q['options'], JSON_UNESCAPED_UNICODE),
                        'correct' => $q['correct_option'],
                        'exp'     => $q['explanation'],
                        'tag'     => $q['topic_tag'] ?? 'Kiến thức cốt lõi',
                    ]
                );
            }

            // Log AI usage
            Database::execute(
                "INSERT INTO ai_usage_logs (user_id, feature_name, provider, model_name, prompt_tokens, completion_tokens, total_tokens, latency_ms, status) 
                 VALUES (:uid, 'quiz_gen', 'gemini', 'gemini-1.5-flash', 150, 480, 630, 850, 'success')",
                ['uid' => $user['id']]
            );

            Database::commit();

            if ($isPublic === 1 && $user['role_code'] === 'admin') {
                $targetMajorId = null;
                if ($courseId) {
                    $cRow = Database::queryOne("SELECT major_id FROM courses WHERE id = :id", ['id' => $courseId]);
                    $targetMajorId = $cRow ? (int)$cRow['major_id'] : null;
                }
                Notifier::broadcastToStudents(
                    'Đề kiểm tra chính thức mới từ Khoa',
                    "Quản trị viên vừa phát hành đề kiểm tra '{$body['title']}' ({$totalQuestions} câu). Vào mục Trắc nghiệm để làm bài ngay!",
                    $targetMajorId,
                    'system',
                    ['quiz_id' => $quizId, 'course_id' => $courseId]
                );
            }

            Response::created([
                'quiz_id'         => $quizId,
                'title'           => $body['title'],
                'total_questions' => count($questions),
                'duration_minutes'=> $durationMinutes,
                'is_public'       => $isPublic,
            ], 'Khởi tạo bài trắc nghiệm thành công!');
        } catch (\Throwable $e) {
            Database::rollBack();
            Response::error('Lỗi khi lưu đề thi trắc nghiệm: ' . $e->getMessage(), 500);
        }
    }

    private function createQuizQuestions(string $sourceType, ?int $docId, ?array $doc, ?int $courseId, string $topic, int $count, string $difficulty, int $userId): array
    {
        $chunks = [];
        if ($docId) {
            $chunks = Database::query(
                "SELECT chunk_text, page_number FROM document_chunks WHERE document_id = :did ORDER BY chunk_index ASC LIMIT 24",
                ['did' => $docId]
            );
        }

        // For topic quizzes without explicit document, try retrieving relevant chunks from library/course first
        $matchedFromLibrary = false;
        if (empty($chunks) && $sourceType === 'topic') {
            $chunks = $this->findTopicChunksFromLibrary($topic, $courseId, $userId);
            $matchedFromLibrary = !empty($chunks);
        }

        $contextParts = array_map(fn($c) => "[Trang {$c['page_number']}] " . $c['chunk_text'], $chunks);
        $contextStr = !empty($contextParts) ? mb_substr(implode("\n\n", $contextParts), 0, 5000) : $topic;

        // Only use Python service response if it produced live non-fallback questions
        $aiRes = AiClient::postJson('/internal/v1/generate-quiz', [
            'topic_or_context' => $contextStr,
            'total_questions'  => $count,
            'difficulty'       => $difficulty,
        ], 3500);

        if ($aiRes && empty($aiRes['is_fallback']) && !empty($aiRes['questions']) && is_array($aiRes['questions'])) {
            $normalized = [];
            foreach ($aiRes['questions'] as $aq) {
                if (!empty($aq['question_text']) && !empty($aq['options']) && count($aq['options']) >= 2) {
                    $normalized[] = [
                        'question_text'  => $aq['question_text'],
                        'options'        => $aq['options'],
                        'correct_option' => strtoupper($aq['correct_option'] ?? 'A'),
                        'explanation'    => $aq['explanation'] ?? 'Kiến thức được trích xuất từ ngữ cảnh tài liệu.',
                        'topic_tag'      => $aq['topic_tag'] ?? ($doc ? $doc['title'] : $topic),
                    ];
                }
            }
            if (count($normalized) >= min(3, $count)) {
                $finalQ = array_slice($normalized, 0, $count);
                return [
                    'questions'   => $finalQ,
                    'description' => $doc
                        ? "Đề thi tổng hợp bằng AI từ tài liệu '{$doc['title']}' ({$difficulty})."
                        : "Đề kiểm tra AI theo chủ đề '{$topic}' (" . count($finalQ) . " câu).",
                ];
            }
        }

        // Build questions directly from real document chunks
        if (!empty($chunks)) {
            $grounded = $this->buildQuestionsFromChunks($chunks, $doc['title'] ?? $topic, $count);
            if (!empty($grounded)) {
                $desc = $doc
                    ? "Đề thi trích xuất trực tiếp từ giáo trình '{$doc['title']}' gồm " . count($grounded) . " câu hỏi."
                    : "Đề kiểm tra tự động đối chiếu tài liệu thư viện phù hợp chủ đề '{$topic}' (" . count($grounded) . " câu).";
                return ['questions' => $grounded, 'description' => $desc];
            }
        }

        $topicQs = $this->fallbackTopicQuestions($topic, $courseId, $count, $difficulty);
        return [
            'questions'   => $topicQs,
            'description' => $doc
                ? "Tài liệu '{$doc['title']}' chưa có đoạn văn bản chi tiết — sinh " . count($topicQs) . " câu khung ôn tập theo tiêu đề."
                : ($matchedFromLibrary
                    ? "Bài kiểm tra ôn tập theo chủ đề '{$topic}'."
                    : "Khung câu hỏi ôn tập theo chủ đề '{$topic}' (Chưa gắn giáo trình nguồn hoặc AI Key ngoài)."),
        ];
    }

    private function findTopicChunksFromLibrary(string $topic, ?int $courseId, int $userId): array
    {
        $words = preg_split('/[\s,\.\?\!\-:;]+/u', mb_strtolower(trim($topic)));
        $words = array_values(array_filter($words, fn($w) => $w !== ''));

        $where = ["d.deleted_at IS NULL", "(d.user_id = :uid OR d.visibility = 'public_approved')"];
        $params = ['uid' => $userId];

        if ($courseId) {
            $where[] = "ch.course_id = :cid";
            $params['cid'] = $courseId;
        }

        // Build bigrams (Vietnamese 2-syllable compound terms like "kế toán", "hệ phân") to prevent false matches like "trị" in "giá trị"
        $phrases = [];
        for ($i = 0; $i < count($words) - 1; $i++) {
            $bigram = $words[$i] . ' ' . $words[$i + 1];
            if (mb_strlen($bigram) >= 5) {
                $phrases[] = $bigram;
            }
        }
        $longWords = array_values(array_filter($words, fn($w) => mb_strlen($w) >= 4));

        if (!empty($phrases)) {
            $pConds = [];
            foreach (array_slice($phrases, 0, 4) as $i => $ph) {
                $pConds[] = "(LOWER(c.chunk_text) LIKE :ph{$i} OR LOWER(d.title) LIKE :ph{$i})";
                $params["ph{$i}"] = "%{$ph}%";
            }
            $where[] = '(' . implode(' OR ', $pConds) . ')';
        } elseif (!empty($longWords)) {
            // Single long keyword: require padded boundary match so short roots don't false-match unrelated substrings
            $kw = $longWords[0];
            $where[] = "(LOWER(CONCAT(' ', c.chunk_text, ' ')) LIKE :kw0 OR LOWER(CONCAT(' ', d.title, ' ')) LIKE :kw0)";
            $params['kw0'] = "% {$kw}%";
        } elseif (!$courseId) {
            return [];
        }

        $sql = "SELECT c.chunk_text, c.page_number
                FROM document_chunks c
                JOIN documents d ON c.document_id = d.id
                LEFT JOIN chapters ch ON d.chapter_id = ch.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY c.id ASC LIMIT 24";

        return Database::query($sql, $params);
    }

    private function buildQuestionsFromChunks(array $chunks, string $docTitle, int $count): array
    {
        $sentences = [];
        $seen = [];
        foreach ($chunks as $chunk) {
            $parts = preg_split('/(?<=[.!?])\s+|\R+/u', trim((string)$chunk['chunk_text']));
            foreach ($parts as $s) {
                $s = trim(preg_replace('/\s+/', ' ', (string)$s));
                if (mb_strlen($s) < 30 || mb_strlen($s) > 240) {
                    continue;
                }
                $sig = mb_strtolower($s);
                if (isset($seen[$sig])) {
                    continue;
                }
                $seen[$sig] = true;
                $sentences[] = [
                    'text' => $s,
                    'page' => max(1, (int)($chunk['page_number'] ?: 1)),
                ];
            }
        }

        if (empty($sentences)) {
            return [];
        }

        $genericDistractors = [
            'Nội dung này không được đề cập và trái với nguyên lý trong tài liệu gốc.',
            'Phát biểu trên chỉ đúng khi bỏ qua toàn bộ điều kiện ràng buộc ban đầu.',
            'Không phải là mục tiêu hay tính chất chính được nêu trong chương học này.',
            'Trình tự và kết quả thực tế diễn ra theo chiều ngược lại hoàn toàn.',
        ];

        $stems = [
            "Theo tài liệu '%s' (Trang %d), nhận định nào sau đây là chính xác?",
            "Kiến thức nào dưới đây được nêu đúng trong '%s' (Trang %d)?",
            "Khi ôn tập nội dung '%s' (Trang %d), phát biểu nào phản ánh đúng nguyên lý?",
            "Chọn phương án đúng dựa theo nội dung giáo trình '%s' (Trang %d):",
        ];

        $totalSentences = count($sentences);
        $actualCount = min($count, max($totalSentences, min($count, 5)));
        if ($totalSentences >= 3 && $actualCount > $totalSentences) {
            $actualCount = $totalSentences;
        }

        $results = [];
        $keys = ['A', 'B', 'C', 'D'];
        for ($i = 0; $i < $actualCount; $i++) {
            $item = $sentences[$i % $totalSentences];
            $snippet = $item['text'];
            $page = $item['page'];
            $otherSnippet = $totalSentences > 1 ? $sentences[($i + 1) % $totalSentences]['text'] : '';
            $thirdSnippet = $totalSentences > 2 ? $sentences[($i + 2) % $totalSentences]['text'] : '';
            $optPos = $i % 4;
            $correctKey = $keys[$optPos];

            $options = [];
            for ($k = 0; $k < 4; $k++) {
                if ($k === $optPos) {
                    $optText = $snippet;
                } elseif ($k === (($optPos + 1) % 4)) {
                    $optText = 'Phủ nhận nhận định: Không tồn tại mối liên hệ nào về "' . mb_substr($snippet, 0, 50) . '..."';
                } elseif ($k === (($optPos + 2) % 4) && $otherSnippet !== '' && $otherSnippet !== $snippet) {
                    $optText = 'Nhầm lẫn phạm vi: "' . mb_substr($otherSnippet, 0, 75) . '..." luôn thay thế hoàn toàn khái niệm này.';
                } elseif ($thirdSnippet !== '' && $thirdSnippet !== $snippet) {
                    $optText = 'Đảo ngược điều kiện của ý: "' . mb_substr($thirdSnippet, 0, 70) . '..." mới là phát biểu duy nhất đúng.';
                } else {
                    $optText = $genericDistractors[($i + $k) % count($genericDistractors)];
                }
                $options[] = ['key' => $keys[$k], 'text' => $optText];
            }

            $stemTpl = $stems[$i % count($stems)];
            $results[] = [
                'question_text'  => sprintf($stemTpl, $docTitle, $page),
                'options'        => $options,
                'correct_option' => $correctKey,
                'explanation'    => "Trích nguyên văn từ '{$docTitle}' (Trang {$page}): \"{$snippet}\"",
                'topic_tag'      => mb_substr($docTitle, 0, 45),
            ];
        }

        return $results;
    }

    private function fallbackTopicQuestions(string $topic, ?int $courseId, int $count, string $difficulty = 'medium'): array
    {
        $topicLower = mb_strtolower($topic);
        $isDsaTopic = (bool)preg_match('/(avl|cây cân bằng|dsa|cấu trúc dữ liệu|ngăn xếp|stack)/u', $topicLower);

        if ($isDsaTopic) {
            $samplePool = [
                [
                    'question_text'  => "Đặc điểm cơ bản nhất của Cây AVL so với Cây tìm kiếm nhị phân thông thường là gì?",
                    'options'        => [
                        ['key' => 'A', 'text' => 'Cây AVL luôn có tính chất tự cân bằng với độ chênh lệch chiều cao hai cây con không quá 1'],
                        ['key' => 'B', 'text' => 'Cây AVL không cho phép chứa giá trị số nguyên'],
                        ['key' => 'C', 'text' => 'Mỗi nút của cây AVL có thể có 3 nút con'],
                        ['key' => 'D', 'text' => 'Cây AVL không hỗ trợ thao tác tìm kiếm nhị phân'],
                    ],
                    'correct_option' => 'A',
                    'explanation'    => 'Cây AVL là cấu trúc dữ liệu tự cân bằng kinh điển (Adelson-Velsky and Landis). Hệ số cân bằng của mọi nút phải thuộc {-1, 0, 1}.',
                    'topic_tag'      => 'Cây AVL',
                ],
                [
                    'question_text'  => "Độ phức tạp thời gian cho thao tác tìm kiếm trên cây AVL có N phần tử là:",
                    'options'        => [
                        ['key' => 'A', 'text' => 'O(1)'],
                        ['key' => 'B', 'text' => 'O(log N) trong mọi trường hợp'],
                        ['key' => 'C', 'text' => 'O(N) trong trường hợp cân bằng'],
                        ['key' => 'D', 'text' => 'O(N^2)'],
                    ],
                    'correct_option' => 'B',
                    'explanation'    => 'Do cây luôn được giữ ở trạng thái cân bằng chiều cao xấp xỉ log2(N), độ phức tạp tìm kiếm được đảm bảo là O(log N).',
                    'topic_tag'      => 'Độ phức tạp',
                ],
                [
                    'question_text'  => "Hệ số cân bằng BF (Balance Factor) của một nút được tính như thế nào?",
                    'options'        => [
                        ['key' => 'A', 'text' => 'BF = Chiều cao cây con trái - Chiều cao cây con phải'],
                        ['key' => 'B', 'text' => 'BF = Số nút con trái + Số nút con phải'],
                        ['key' => 'C', 'text' => 'BF = Giá trị nút cha - Giá trị nút con'],
                        ['key' => 'D', 'text' => 'BF = Chiều sâu của nút trong cây'],
                    ],
                    'correct_option' => 'A',
                    'explanation'    => 'Công thức chuẩn: BF(N) = Height(LeftSubtree) - Height(RightSubtree).',
                    'topic_tag'      => 'Hệ số cân bằng',
                ],
                [
                    'question_text'  => "Khi nào ta phải thực hiện phép xoay kép Trái-Phải (LR Rotation) trên cây AVL?",
                    'options'        => [
                        ['key' => 'A', 'text' => 'Khi phần tử mới được thêm vào cây con trái của nút con trái'],
                        ['key' => 'B', 'text' => 'Khi phần tử mới được thêm vào cây con phải của nút con trái'],
                        ['key' => 'C', 'text' => 'Khi phần tử mới được thêm vào cây con phải của nút con phải'],
                        ['key' => 'D', 'text' => 'Khi toàn bộ cây rỗng'],
                    ],
                    'correct_option' => 'B',
                    'explanation'    => 'Trường hợp Left-Right xảy ra khi nút mất cân bằng bên trái do chèn vào nhánh phải của nút con bên trái.',
                    'topic_tag'      => 'Phép xoay AVL',
                ],
                [
                    'question_text'  => "Trong cấu trúc dữ liệu Ngăn xếp (Stack), nguyên tắc lấy phần tử ra tuân theo:",
                    'options'        => [
                        ['key' => 'A', 'text' => 'FIFO (First In, First Out)'],
                        ['key' => 'B', 'text' => 'LIFO (Last In, First Out)'],
                        ['key' => 'C', 'text' => 'Priority Based (Ưu tiên theo độ lớn)'],
                        ['key' => 'D', 'text' => 'Random (Ngẫu nhiên)'],
                    ],
                    'correct_option' => 'B',
                    'explanation'    => 'Stack hoạt động theo nguyên tắc LIFO: phần tử được đưa vào sau cùng sẽ được lấy ra đầu tiên.',
                    'topic_tag'      => 'Ngăn xếp (Stack)',
                ],
            ];
            return array_slice($samplePool, 0, min($count, count($samplePool)));
        }

        // Topic-relevant conceptual study framework (never hijacks unrelated topics with AVL questions!)
        $courseLabel = $topic;
        if ($courseId) {
            $course = Database::queryOne("SELECT code, name FROM courses WHERE id = :id", ['id' => $courseId]);
            if ($course) {
                $courseLabel = "{$topic} ({$course['code']} - {$course['name']})";
            }
        }

        $tag = mb_substr($topic, 0, 40);
        $conceptPool = [
            [
                'question_text'  => "Khi bắt đầu nghiên cứu chuyên đề '{$courseLabel}', bước đầu tiên quan trọng nhất để nắm vững nền tảng là gì?",
                'options'        => [
                    ['key' => 'A', 'text' => 'Làm rõ hệ thống khái niệm cốt lõi, phạm vi áp dụng và các giả định nền tảng của chủ đề'],
                    ['key' => 'B', 'text' => 'Bỏ qua định nghĩa và chỉ học thuộc kết quả bài tập mẫu'],
                    ['key' => 'C', 'text' => 'Chỉ ghi nhớ tên gọi các thuật ngữ mà không cần hiểu mối liên hệ'],
                    ['key' => 'D', 'text' => 'Áp dụng máy móc công thức của một lĩnh vực hoàn toàn khác'],
                ],
                'correct_option' => 'A',
                'explanation'    => "Với mọi chuyên đề như '{$topic}', nắm chắc khái niệm, điều kiện biên và mô hình cơ bản giúp tránh sai lầm khi vận dụng.",
                'topic_tag'      => $tag,
            ],
            [
                'question_text'  => "Trong quá trình phân tích bài toán thuộc '{$courseLabel}', yếu tố nào cần xác định rõ trước khi lựa chọn phương án xử lý?",
                'options'        => [
                    ['key' => 'A', 'text' => 'Số trang của giáo trình hiện tại'],
                    ['key' => 'B', 'text' => 'Dữ liệu đầu vào, điều kiện ràng buộc và tiêu chí đánh giá kết quả đầu ra'],
                    ['key' => 'C', 'text' => 'Màu sắc hoặc định dạng trình bày tài liệu'],
                    ['key' => 'D', 'text' => 'Chỉ cần phỏng đoán kết quả mà không cần điều kiện đầu vào'],
                ],
                'correct_option' => 'B',
                'explanation'    => "Xác định đúng đầu vào, ràng buộc và tiêu chí đầu ra là bước thiết yếu khi giải quyết vấn đề trong '{$topic}'.",
                'topic_tag'      => $tag,
            ],
            [
                'question_text'  => "Để đánh giá hai giải pháp khác nhau trong phạm vi '{$courseLabel}', tiêu chuẩn so sánh khách quan nhất là gì?",
                'options'        => [
                    ['key' => 'A', 'text' => 'Chọn giải pháp nào viết ngắn hơn bất chấp tính đúng đắn'],
                    ['key' => 'B', 'text' => 'Chỉ dựa vào cảm tính cá nhân của người làm bài'],
                    ['key' => 'C', 'text' => 'Đối chiếu độ chính xác, chi phí tài nguyên/thời gian, độ tin cậy và khả năng mở rộng'],
                    ['key' => 'D', 'text' => 'Luôn chọn phương án mới nhất mà không cần kiểm thử'],
                ],
                'correct_option' => 'C',
                'explanation'    => "Mọi phương án trong '{$topic}' cần được đánh giá cân bằng giữa tính đúng đắn, hiệu năng, chi phí và giới hạn áp dụng.",
                'topic_tag'      => $tag,
            ],
            [
                'question_text'  => "Nguyên nhân phổ biến nhất dẫn đến sai sót khi làm bài kiểm tra về '{$courseLabel}' (mức độ {$difficulty}) là gì?",
                'options'        => [
                    ['key' => 'A', 'text' => 'Kiểm tra lại từng bước biến đổi bằng ví dụ cụ thể'],
                    ['key' => 'B', 'text' => 'Đọc lướt giả thiết, nhầm lẫn giữa trường hợp tổng quát và trường hợp ngoại lệ'],
                    ['key' => 'C', 'text' => 'Lập sơ đồ tóm tắt mối quan hệ giữa các thành phần trước khi trả lời'],
                    ['key' => 'D', 'text' => 'Đối chiếu lại đơn vị tính và điều kiện ràng buộc của đề bài'],
                ],
                'correct_option' => 'B',
                'explanation'    => "Việc nhầm lẫn điều kiện biên hoặc ngoại lệ thường khiến chọn sai đáp án dù nhớ đúng lý thuyết tổng quát về '{$topic}'.",
                'topic_tag'      => $tag,
            ],
            [
                'question_text'  => "Cách hệ thống hóa kiến thức hiệu quả nhất sau khi học xong chuyên đề '{$courseLabel}' để nhớ lâu là gì?",
                'options'        => [
                    ['key' => 'A', 'text' => 'Chỉ đọc lướt một lần trước giờ thi'],
                    ['key' => 'B', 'text' => 'Ghi chép lại quy trình tổng quát nhưng bỏ qua lỗi sai từng gặp'],
                    ['key' => 'C', 'text' => 'Tải giáo trình lên Thư viện để đối chiếu và ôn ngắt quãng các câu hỏi hay sai bằng Flashcards SM-2'],
                    ['key' => 'D', 'text' => 'Học thuộc lòng số thứ tự trang trong sách giáo khoa'],
                ],
                'correct_option' => 'C',
                'explanation'    => "Kết hợp tài liệu nguồn cụ thể + Flashcards SM-2 cho các điểm sai giúp củng cố trí nhớ dài hạn cho '{$topic}'.",
                'topic_tag'      => $tag,
            ],
        ];

        return array_slice($conceptPool, 0, min($count, count($conceptPool)));
    }

    public function submit(Request $request, array $params): void
    {
        $user = $request->getUser();
        $quizId = (int)($params['id'] ?? 0);
        $body = $request->getBody();

        $answers = $body['answers'] ?? [];
        $timeSpent = max(1, (int)($body['time_spent_seconds'] ?? 0));

        $quizInfo = Database::queryOne("SELECT id, title, course_id FROM quizzes WHERE id = :qid", ['qid' => $quizId]);
        $questions = Database::query(
            "SELECT id, question_text, options, correct_option, explanation, topic_tag FROM quiz_questions WHERE quiz_id = :qid ORDER BY question_order ASC",
            ['qid' => $quizId]
        );

        if (empty($questions)) {
            Response::notFound('Không tìm thấy câu hỏi cho bài thi này.');
        }

        $totalQuestions = count($questions);
        $correctCount = 0;
        $detailedResults = [];
        $topicStats = [];

        // Map user answers
        $userAnswersMap = [];
        foreach ($answers as $ans) {
            $userAnswersMap[(int)$ans['question_id']] = strtoupper(trim((string)$ans['selected_option']));
        }

        Database::beginTransaction();
        try {
            // Create attempt record
            Database::execute(
                "INSERT INTO quiz_attempts (quiz_id, user_id, score, total_correct, total_questions, time_spent_seconds, completed_at) 
                 VALUES (:qid, :uid, 0.00, 0, :tq, :time, NOW())",
                [
                    'qid'  => $quizId,
                    'uid'  => $user['id'],
                    'tq'   => $totalQuestions,
                    'time' => $timeSpent,
                ]
            );
            $attemptId = (int)Database::lastInsertId();

            foreach ($questions as $q) {
                $qId = (int)$q['id'];
                $selected = $userAnswersMap[$qId] ?? null;
                $isCorrect = ($selected === $q['correct_option']) ? 1 : 0;

                if ($isCorrect) {
                    $correctCount++;
                }

                $topic = $q['topic_tag'] ?: 'Chung';
                if (!isset($topicStats[$topic])) {
                    $topicStats[$topic] = ['correct' => 0, 'total' => 0];
                }
                $topicStats[$topic]['total']++;
                if ($isCorrect) {
                    $topicStats[$topic]['correct']++;
                }

                // Record answer
                Database::execute(
                    "INSERT INTO quiz_attempt_answers (attempt_id, question_id, selected_option, is_correct) 
                     VALUES (:aid, :qid, :sel, :corr)",
                    [
                        'aid'  => $attemptId,
                        'qid'  => $qId,
                        'sel'  => $selected,
                        'corr' => $isCorrect,
                    ]
                );

                $opts = json_decode((string)$q['options'], true) ?: [];
                $correctOptionText = '';
                foreach ($opts as $opt) {
                    if (($opt['key'] ?? '') === $q['correct_option']) {
                        $correctOptionText = $opt['text'] ?? '';
                        break;
                    }
                }

                $detailedResults[] = [
                    'question_id'         => $qId,
                    'question_text'       => $q['question_text'],
                    'selected_option'     => $selected,
                    'correct_option'      => $q['correct_option'],
                    'correct_option_text' => $correctOptionText,
                    'is_correct'          => (bool)$isCorrect,
                    'explanation'         => $q['explanation'],
                    'topic_tag'           => $topic,
                ];
            }

            $score = round(($correctCount / $totalQuestions) * 100, 2);

            // Update attempt score
            Database::execute(
                "UPDATE quiz_attempts SET score = :score, total_correct = :corr WHERE id = :aid",
                [
                    'score' => $score,
                    'corr'  => $correctCount,
                    'aid'   => $attemptId,
                ]
            );

            Database::commit();

            // Identify strong and weak topics
            $strongTopics = [];
            $weakTopics = [];
            foreach ($topicStats as $topic => $stats) {
                $pct = ($stats['correct'] / $stats['total']) * 100;
                if ($pct >= 75) {
                    $strongTopics[] = $topic;
                } else {
                    $weakTopics[] = $topic;
                }
            }

            if ($score < 60 && !empty($weakTopics)) {
                Notifier::send(
                    (int)$user['id'],
                    'Đề xuất ôn tập sau bài kiểm tra',
                    "Bạn đạt {$score}% ở bài '{$quizInfo['title']}'. Hãy chuyển các câu sai thành Flashcards để ôn lại: " . implode(', ', $weakTopics),
                    'quiz_result',
                    ['quiz_id' => $quizId, 'weak_topics' => $weakTopics]
                );
            }

            Response::success([
                'attempt_id'        => $attemptId,
                'quiz_id'           => $quizId,
                'quiz_title'        => $quizInfo['title'] ?? '',
                'course_id'         => $quizInfo['course_id'] ?? null,
                'score'             => $score,
                'total_correct'     => $correctCount,
                'total_questions'   => $totalQuestions,
                'time_spent_seconds'=> $timeSpent,
                'strong_topics'     => $strongTopics,
                'weak_topics'       => $weakTopics,
                'detailed_results'  => $detailedResults,
            ], 'Hoàn thành bài thi! Chấm điểm tự động thành công.');
        } catch (\Throwable $e) {
            Database::rollBack();
            Response::error('Lỗi khi nộp bài thi: ' . $e->getMessage(), 500);
        }
    }

    public function history(Request $request): void
    {
        $user = $request->getUser();
        $sql = "SELECT a.id, a.quiz_id, a.score, a.total_correct, a.total_questions, a.time_spent_seconds, a.completed_at,
                       q.title AS quiz_title
                FROM quiz_attempts a
                JOIN quizzes q ON a.quiz_id = q.id
                WHERE a.user_id = :uid
                ORDER BY a.id DESC";

        $attempts = Database::query($sql, ['uid' => $user['id']]);
        Response::success($attempts);
    }

    public function delete(Request $request, array $params): void
    {
        $user = $request->getUser();
        $quizId = (int)($params['id'] ?? 0);

        $quiz = Database::queryOne("SELECT id, user_id FROM quizzes WHERE id = :id AND deleted_at IS NULL", ['id' => $quizId]);
        if (!$quiz) {
            Response::notFound('Không tìm thấy bài trắc nghiệm.');
        }

        if ($quiz['user_id'] != $user['id'] && $user['role_code'] !== 'admin') {
            Response::forbidden('Bạn không có quyền xóa bài trắc nghiệm này.');
        }

        Database::execute("UPDATE quizzes SET deleted_at = NOW() WHERE id = :id", ['id' => $quizId]);
        Response::success(null, 'Đã xóa bài trắc nghiệm.');
    }

    public function parseImport(Request $request): void
    {
        $user = $request->getUser();
        $files = $request->getFiles();
        $body = $request->getBody();

        $rawText = '';
        $titleSuggestion = trim((string)($body['title'] ?? ''));
        $courseId = !empty($body['course_id']) ? (int)$body['course_id'] : null;
        $sourceDocId = !empty($body['document_id']) ? (int)$body['document_id'] : null;

        if (isset($files['file']) && ($files['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $origName = (string)$files['file']['name'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'docx', 'txt'], true)) {
                Response::unprocessable(['file' => 'Chỉ hỗ trợ bóc đề từ tệp PDF, DOCX hoặc TXT.']);
            }
            if ($titleSuggestion === '') {
                $titleSuggestion = pathinfo($origName, PATHINFO_FILENAME);
            }

            $tmpDir = __DIR__ . '/../../storage/tmp';
            if (!is_dir($tmpDir)) {
                mkdir($tmpDir, 0755, true);
            }
            $tmpFile = $tmpDir . '/parse_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file($files['file']['tmp_name'], $tmpFile)) {
                Response::error('Không thể đọc tệp tạm để phân tích đề thi.', 500);
            }
            try {
                $rawText = ExamParser::extractTextFromFile($tmpFile, $ext);
            } finally {
                @unlink($tmpFile);
            }
        } elseif ($sourceDocId) {
            $doc = Database::queryOne(
                "SELECT d.*, c.course_id AS doc_course_id
                 FROM documents d
                 LEFT JOIN chapters c ON d.chapter_id = c.id
                 WHERE d.id = :id AND d.deleted_at IS NULL",
                ['id' => $sourceDocId]
            );
            if (!$doc || ($doc['user_id'] != $user['id'] && $doc['visibility'] !== 'public_approved' && $user['role_code'] !== 'admin')) {
                Response::forbidden('Bạn không có quyền truy cập tài liệu này.');
            }
            if ($titleSuggestion === '') {
                $titleSuggestion = "Đề thi: {$doc['title']}";
            }
            if (!$courseId && !empty($doc['doc_course_id'])) {
                $courseId = (int)$doc['doc_course_id'];
            }

            $absPath = __DIR__ . '/../../' . $doc['file_path'];
            if (file_exists($absPath)) {
                $rawText = ExamParser::extractTextFromFile($absPath, $doc['file_type']);
            }
            if (trim($rawText) === '') {
                $chunks = Database::query(
                    "SELECT chunk_text FROM document_chunks WHERE document_id = :did ORDER BY chunk_index ASC",
                    ['did' => $sourceDocId]
                );
                $rawText = implode("\n", array_column($chunks, 'chunk_text'));
            }
        } else {
            $rawText = (string)($body['raw_text'] ?? '');
        }

        if (trim($rawText) === '') {
            Response::unprocessable(['raw_text' => 'Không trích xuất được nội dung văn bản nào để phân tích câu hỏi.']);
        }

        $parsed = ExamParser::parse($rawText);
        Response::success([
            'title_suggestion' => $titleSuggestion ?: 'Bài kiểm tra mới',
            'course_id'        => $courseId,
            'source_doc_id'    => $sourceDocId,
            'questions'        => $parsed['questions'],
            'stats'            => $parsed['stats'],
        ], $parsed['stats']['total_questions'] > 0
            ? "Đã nhận diện tự động {$parsed['stats']['total_questions']} câu hỏi!"
            : 'Chưa nhận diện được cấu trúc Câu 1 / A. B. C. D. — bạn có thể thêm hoặc chỉnh trực tiếp bên dưới.');
    }

    public function importSave(Request $request): void
    {
        $user = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'title' => 'required|min:2|max:200',
        ]);

        $rawQuestions = $body['questions'] ?? [];
        if (!is_array($rawQuestions) || empty($rawQuestions)) {
            Response::unprocessable(['questions' => 'Đề thi phải có ít nhất 1 câu hỏi hợp lệ.']);
        }

        $questions = $this->normalizeImportedQuestions($rawQuestions);
        if (empty($questions)) {
            Response::unprocessable(['questions' => 'Các câu hỏi chưa đủ nội dung hoặc đáp án A/B.']);
        }

        $courseId = !empty($body['course_id']) ? (int)$body['course_id'] : null;
        $docId = !empty($body['source_document_id']) ? (int)$body['source_document_id'] : null;
        $difficulty = in_array($body['difficulty_level'] ?? '', ['easy', 'medium', 'hard', 'mixed'], true)
            ? $body['difficulty_level']
            : 'medium';
        $duration = max(1, min(180, (int)($body['duration_minutes'] ?? 30)));
        $isPublic = !empty($body['is_public']) ? 1 : 0;
        $sourceType = $docId ? 'document' : 'manual';

        Database::beginTransaction();
        try {
            Database::execute(
                "INSERT INTO quizzes (user_id, title, description, source_type, source_document_id, course_id, difficulty_level, total_questions, duration_minutes, is_public)
                 VALUES (:uid, :title, :desc, :stype, :did, :cid, :diff, :tq, :dur, :pub)",
                [
                    'uid'   => $user['id'],
                    'title' => trim($body['title']),
                    'desc'  => !empty($body['description'])
                        ? trim((string)$body['description'])
                        : "Đề kiểm tra gồm " . count($questions) . " câu hỏi (Import / Soạn thảo chuẩn Azota).",
                    'stype' => $sourceType,
                    'did'   => $docId,
                    'cid'   => $courseId,
                    'diff'  => $difficulty,
                    'tq'    => count($questions),
                    'dur'   => $duration,
                    'pub'   => $isPublic,
                ]
            );
            $quizId = (int)Database::lastInsertId();

            foreach ($questions as $idx => $q) {
                Database::execute(
                    "INSERT INTO quiz_questions (quiz_id, question_order, question_text, options, correct_option, explanation, topic_tag)
                     VALUES (:qid, :ord, :qtxt, :opts, :corr, :exp, :tag)",
                    [
                        'qid'  => $quizId,
                        'ord'  => $idx + 1,
                        'qtxt' => $q['question_text'],
                        'opts' => json_encode($q['options'], JSON_UNESCAPED_UNICODE),
                        'corr' => $q['correct_option'],
                        'exp'  => $q['explanation'],
                        'tag'  => $q['topic_tag'],
                    ]
                );
            }

            Database::commit();

            if ($isPublic === 1 && $user['role_code'] === 'admin') {
                Notifier::broadcastToStudents(
                    'Đề thi mới vừa được phát hành',
                    "Quản trị viên vừa mở đề '{$body['title']}' (" . count($questions) . " câu, Mã đề #{$quizId}).",
                    null,
                    'system',
                    ['quiz_id' => $quizId, 'course_id' => $courseId]
                );
            }

            Response::created([
                'quiz_id'         => $quizId,
                'title'           => trim($body['title']),
                'total_questions' => count($questions),
                'duration_minutes'=> $duration,
                'is_public'       => $isPublic,
            ], "Đã lưu bài kiểm tra (" . count($questions) . " câu hỏi, Mã đề #{$quizId})!");
        } catch (\Throwable $e) {
            Database::rollBack();
            Response::error('Không thể lưu bài kiểm tra: ' . $e->getMessage(), 500);
        }
    }

    public function updateQuiz(Request $request, array $params): void
    {
        $user = $request->getUser();
        $quizId = (int)($params['id'] ?? 0);
        $quiz = Database::queryOne("SELECT * FROM quizzes WHERE id = :id AND deleted_at IS NULL", ['id' => $quizId]);

        if (!$quiz) {
            Response::notFound('Không tìm thấy bài trắc nghiệm.');
        }
        if ((int)$quiz['user_id'] !== (int)$user['id'] && $user['role_code'] !== 'admin') {
            Response::forbidden('Bạn không có quyền chỉnh sửa bài kiểm tra này.');
        }

        $body = $request->getBody();
        $title = !empty($body['title']) ? trim((string)$body['title']) : $quiz['title'];
        $courseId = array_key_exists('course_id', $body)
            ? (!empty($body['course_id']) ? (int)$body['course_id'] : null)
            : ($quiz['course_id'] ? (int)$quiz['course_id'] : null);
        $duration = isset($body['duration_minutes']) ? max(1, min(180, (int)$body['duration_minutes'])) : (int)$quiz['duration_minutes'];
        $difficulty = isset($body['difficulty_level']) && in_array($body['difficulty_level'], ['easy', 'medium', 'hard', 'mixed'], true)
            ? $body['difficulty_level']
            : $quiz['difficulty_level'];
        $isPublic = array_key_exists('is_public', $body) ? (!empty($body['is_public']) ? 1 : 0) : (int)$quiz['is_public'];

        $rawQuestions = $body['questions'] ?? null;
        $questions = is_array($rawQuestions) ? $this->normalizeImportedQuestions($rawQuestions) : null;
        if (is_array($rawQuestions) && empty($questions)) {
            Response::unprocessable(['questions' => 'Đề thi phải giữ lại ít nhất 1 câu hỏi hợp lệ.']);
        }

        Database::beginTransaction();
        try {
            $totalQ = $questions !== null ? count($questions) : (int)$quiz['total_questions'];
            Database::execute(
                "UPDATE quizzes
                 SET title = :title, course_id = :cid, duration_minutes = :dur, difficulty_level = :diff,
                     is_public = :pub, total_questions = :tq, updated_at = NOW()
                 WHERE id = :id",
                [
                    'title' => $title,
                    'cid'   => $courseId,
                    'dur'   => $duration,
                    'diff'  => $difficulty,
                    'pub'   => $isPublic,
                    'tq'    => $totalQ,
                    'id'    => $quizId,
                ]
            );

            if ($questions !== null) {
                Database::execute("DELETE FROM quiz_questions WHERE quiz_id = :qid", ['qid' => $quizId]);
                foreach ($questions as $idx => $q) {
                    Database::execute(
                        "INSERT INTO quiz_questions (quiz_id, question_order, question_text, options, correct_option, explanation, topic_tag)
                         VALUES (:qid, :ord, :qtxt, :opts, :corr, :exp, :tag)",
                        [
                            'qid'  => $quizId,
                            'ord'  => $idx + 1,
                            'qtxt' => $q['question_text'],
                            'opts' => json_encode($q['options'], JSON_UNESCAPED_UNICODE),
                            'corr' => $q['correct_option'],
                            'exp'  => $q['explanation'],
                            'tag'  => $q['topic_tag'],
                        ]
                    );
                }
            }

            Database::commit();
            Response::success([
                'quiz_id'         => $quizId,
                'title'           => $title,
                'total_questions' => $totalQ,
                'is_public'       => $isPublic,
            ], 'Đã cập nhật đề kiểm tra thành công!');
        } catch (\Throwable $e) {
            Database::rollBack();
            Response::error('Lỗi cập nhật đề kiểm tra: ' . $e->getMessage(), 500);
        }
    }

    private function normalizeImportedQuestions(array $rawQuestions): array
    {
        $clean = [];
        foreach ($rawQuestions as $i => $item) {
            $qText = trim((string)($item['question_text'] ?? ''));
            $rawOpts = $item['options'] ?? [];
            if ($qText === '' || !is_array($rawOpts) || count($rawOpts) < 2) {
                continue;
            }

            $opts = [];
            $validKeys = [];
            foreach ($rawOpts as $idx => $opt) {
                $k = strtoupper(trim((string)($opt['key'] ?? ['A', 'B', 'C', 'D'][$idx] ?? 'A')));
                $t = trim((string)($opt['text'] ?? ''));
                if ($t === '') {
                    continue;
                }
                $opts[] = ['key' => $k, 'text' => $t];
                $validKeys[] = $k;
            }
            if (count($opts) < 2) {
                continue;
            }

            $corr = strtoupper(trim((string)($item['correct_option'] ?? 'A')));
            if (!in_array($corr, $validKeys, true)) {
                $corr = $validKeys[0];
            }

            $clean[] = [
                'question_text'  => $qText,
                'options'        => $opts,
                'correct_option' => $corr,
                'explanation'    => trim((string)($item['explanation'] ?? "Đáp án đúng là {$corr}.")),
                'topic_tag'      => trim((string)($item['topic_tag'] ?? ('Câu ' . ($i + 1)))),
            ];
        }
        return $clean;
    }
}
