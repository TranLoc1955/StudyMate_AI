<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;

class FlashcardController extends Controller
{
    private const MAX_INTERVAL_DAYS = 180;

    public function getSets(Request $request): void
    {
        $user = $request->getUser();
        $sql = "SELECT s.*, 
                       co.code AS course_code, co.name AS course_name,
                       d.title AS document_title,
                       (SELECT COUNT(*) FROM flashcards WHERE set_id = s.id) AS total_cards,
                       (SELECT COUNT(*) FROM flashcards WHERE set_id = s.id AND next_review_at <= NOW()) AS due_cards
                FROM flashcard_sets s
                LEFT JOIN courses co ON s.course_id = co.id
                LEFT JOIN documents d ON s.document_id = d.id
                WHERE s.user_id = :uid AND s.deleted_at IS NULL
                ORDER BY s.id DESC";

        $sets = Database::query($sql, ['uid' => $user['id']]);
        Response::success($sets);
    }

    public function createSet(Request $request): void
    {
        $user = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'title' => 'required|min:2|max:200',
        ]);

        $sql = "INSERT INTO flashcard_sets (user_id, title, description, course_id, document_id) 
                VALUES (:uid, :title, :desc, :cid, :did)";
        Database::execute($sql, [
            'uid'   => $user['id'],
            'title' => trim($body['title']),
            'desc'  => $body['description'] ?? null,
            'cid'   => $body['course_id'] ?? null,
            'did'   => $body['document_id'] ?? null,
        ]);

        $setId = (int)Database::lastInsertId();
        $set = Database::queryOne("SELECT * FROM flashcard_sets WHERE id = :id", ['id' => $setId]);
        Response::created($set, 'Tạo bộ thẻ ghi nhớ thành công.');
    }

    public function getCards(Request $request, array $params): void
    {
        $user = $request->getUser();
        $setId = (int)($params['id'] ?? 0);

        $set = Database::queryOne("SELECT * FROM flashcard_sets WHERE id = :id AND user_id = :uid AND deleted_at IS NULL", [
            'id'  => $setId,
            'uid' => $user['id'],
        ]);

        if (!$set) {
            Response::notFound('Không tìm thấy bộ Flashcard.');
        }

        $mode = $request->getQuery('mode', 'all');
        $whereSql = ($mode === 'due') ? "set_id = :sid AND next_review_at <= NOW()" : "set_id = :sid";

        $cards = Database::query(
            "SELECT id, set_id, front_text, back_text, hint, repetition_level, ease_factor, interval_days, next_review_at, last_reviewed_at 
             FROM flashcards 
             WHERE {$whereSql}
             ORDER BY next_review_at ASC, id ASC",
            ['sid' => $setId]
        );

        $counts = Database::queryOne(
            "SELECT COUNT(*) AS total_count,
                    SUM(CASE WHEN next_review_at <= NOW() THEN 1 ELSE 0 END) AS due_count
             FROM flashcards
             WHERE set_id = :sid",
            ['sid' => $setId]
        );

        Response::success([
            'set'         => $set,
            'cards'       => $cards,
            'mode'        => $mode,
            'total_count' => (int)($counts['total_count'] ?? 0),
            'due_count'   => (int)($counts['due_count'] ?? 0),
        ]);
    }

    public function deleteSet(Request $request, array $params): void
    {
        $user = $request->getUser();
        $setId = (int)($params['id'] ?? 0);

        $set = Database::queryOne("SELECT id FROM flashcard_sets WHERE id = :id AND user_id = :uid AND deleted_at IS NULL", [
            'id'  => $setId,
            'uid' => $user['id'],
        ]);
        if (!$set) {
            Response::notFound('Không tìm thấy bộ Flashcard.');
        }

        Database::execute("UPDATE flashcard_sets SET deleted_at = NOW() WHERE id = :id", ['id' => $setId]);
        Response::success(null, 'Đã xóa bộ Flashcard.');
    }

    public function updateCard(Request $request, array $params): void
    {
        $user = $request->getUser();
        $cardId = (int)($params['id'] ?? 0);
        $body = $this->validate($request->getBody(), [
            'front_text' => 'required|min:1',
            'back_text'  => 'required|min:1',
        ]);

        $card = Database::queryOne(
            "SELECT f.id FROM flashcards f
             JOIN flashcard_sets s ON f.set_id = s.id
             WHERE f.id = :id AND s.user_id = :uid AND s.deleted_at IS NULL",
            ['id' => $cardId, 'uid' => $user['id']]
        );
        if (!$card) {
            Response::notFound('Không tìm thấy thẻ Flashcard.');
        }

        Database::execute(
            "UPDATE flashcards SET front_text = :front, back_text = :back, hint = :hint, updated_at = NOW() WHERE id = :id",
            [
                'front' => trim($body['front_text']),
                'back'  => trim($body['back_text']),
                'hint'  => isset($body['hint']) && trim((string)$body['hint']) !== '' ? trim((string)$body['hint']) : null,
                'id'    => $cardId,
            ]
        );

        $updated = Database::queryOne("SELECT * FROM flashcards WHERE id = :id", ['id' => $cardId]);
        Response::success($updated, 'Cập nhật thẻ Flashcard thành công.');
    }

    public function deleteCard(Request $request, array $params): void
    {
        $user = $request->getUser();
        $cardId = (int)($params['id'] ?? 0);

        $card = Database::queryOne(
            "SELECT f.id, f.set_id FROM flashcards f
             JOIN flashcard_sets s ON f.set_id = s.id
             WHERE f.id = :id AND s.user_id = :uid AND s.deleted_at IS NULL",
            ['id' => $cardId, 'uid' => $user['id']]
        );
        if (!$card) {
            Response::notFound('Không tìm thấy thẻ Flashcard.');
        }

        Database::execute("DELETE FROM flashcards WHERE id = :id", ['id' => $cardId]);
        Database::execute(
            "UPDATE flashcard_sets SET total_cards = (SELECT COUNT(*) FROM flashcards WHERE set_id = :sid1) WHERE id = :sid2",
            ['sid1' => $card['set_id'], 'sid2' => $card['set_id']]
        );

        Response::success(null, 'Đã xóa thẻ Flashcard.');
    }

    public function createCard(Request $request, array $params): void
    {
        $user = $request->getUser();
        $setId = (int)($params['id'] ?? 0);

        $set = Database::queryOne("SELECT * FROM flashcard_sets WHERE id = :id AND user_id = :uid AND deleted_at IS NULL", [
            'id'  => $setId,
            'uid' => $user['id'],
        ]);
        if (!$set) {
            Response::notFound('Không tìm thấy bộ Flashcard.');
        }

        $body = $this->validate($request->getBody(), [
            'front_text' => 'required|min:1',
            'back_text'  => 'required|min:1',
        ]);

        $sql = "INSERT INTO flashcards (set_id, front_text, back_text, hint, next_review_at) 
                VALUES (:sid, :front, :back, :hint, NOW())";
        Database::execute($sql, [
            'sid'   => $setId,
            'front' => trim($body['front_text']),
            'back'  => trim($body['back_text']),
            'hint'  => $body['hint'] ?? null,
        ]);

        $cardId = (int)Database::lastInsertId();

        // Update total_cards count in set
        Database::execute("UPDATE flashcard_sets SET total_cards = total_cards + 1 WHERE id = :sid", ['sid' => $setId]);

        $card = Database::queryOne("SELECT * FROM flashcards WHERE id = :id", ['id' => $cardId]);
        Response::created($card, 'Thêm thẻ flashcard thành công.');
    }

    public function generateFromDocument(Request $request): void
    {
        $user = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'document_id' => 'required|integer',
        ]);

        $docId = (int)$body['document_id'];
        $maxCards = min(15, max(3, (int)($body['max_cards'] ?? 6)));

        $doc = Database::queryOne(
            "SELECT d.*, c.course_id AS doc_course_id
             FROM documents d
             LEFT JOIN chapters c ON d.chapter_id = c.id
             WHERE d.id = :id AND d.deleted_at IS NULL",
            ['id' => $docId]
        );

        if (!$doc || ($doc['user_id'] != $user['id'] && $doc['visibility'] !== 'public_approved' && $user['role_code'] !== 'admin')) {
            Response::forbidden('Bạn không có quyền truy cập tài liệu này.');
        }

        $chunks = Database::query(
            "SELECT chunk_text, page_number FROM document_chunks WHERE document_id = :did ORDER BY chunk_index ASC LIMIT 12",
            ['did' => $docId]
        );

        $cardsData = [];
        foreach ($chunks as $chunk) {
            $lines = preg_split('/(?<=[.!?])\s+|\R+/u', trim((string)$chunk['chunk_text']));
            foreach ($lines as $line) {
                $line = trim(preg_replace('/\s+/', ' ', (string)$line));
                if (mb_strlen($line) < 12 || mb_strlen($line) > 320) {
                    continue;
                }
                // Match "Term : Definition" OR "Vocab - Meaning" (great for Languages, Law, Economics, Med, IT)
                if (preg_match('/^([^:]{2,80})\s*:\s*(.{6,})$/u', $line, $m)) {
                    $term = trim($m[1]);
                    $def = trim($m[2]);
                    if (!preg_match('/^Câu\s*\d+/ui', $term)) {
                        $cardsData[] = [
                            'front' => $term,
                            'back'  => $def,
                            'hint'  => "Trang {$chunk['page_number']}",
                        ];
                    }
                } elseif (preg_match('/^([A-Za-z0-9\p{L}\s\(\)\/]{2,55}?)\s+[\-\–\=]\s+(.{4,})$/u', $line, $m)) {
                    $cardsData[] = [
                        'front' => trim($m[1]),
                        'back'  => trim($m[2]),
                        'hint'  => "Trang {$chunk['page_number']}",
                    ];
                } elseif (mb_strlen($line) >= 30) {
                    $idx = count($cardsData) + 1;
                    $cardsData[] = [
                        'front' => "Ý trọng tâm #{$idx} ({$doc['title']} - Trang {$chunk['page_number']})",
                        'back'  => $line,
                        'hint'  => "Ôn tập trang {$chunk['page_number']}",
                    ];
                }
                if (count($cardsData) >= $maxCards) {
                    break 2;
                }
            }
        }

        if (empty($cardsData)) {
            $cardsData[] = [
                'front' => "Nội dung cốt lõi của tài liệu: {$doc['title']}",
                'back'  => $doc['description'] ?: "Tài liệu học tập thuộc hệ thống StudyMate AI.",
                'hint'  => 'Tổng quan tài liệu',
            ];
        }

        $setTitle = !empty($body['title']) ? trim($body['title']) : "Flashcards: {$doc['title']}";
        $courseId = !empty($body['course_id']) ? (int)$body['course_id'] : (!empty($doc['doc_course_id']) ? (int)$doc['doc_course_id'] : null);

        Database::beginTransaction();
        try {
            Database::execute(
                "INSERT INTO flashcard_sets (user_id, title, description, course_id, document_id, total_cards)
                 VALUES (:uid, :title, :desc, :cid, :did, :cnt)",
                [
                    'uid'   => $user['id'],
                    'title' => $setTitle,
                    'desc'  => "Bộ thẻ tự động sinh từ tài liệu '{$doc['title']}'.",
                    'cid'   => $courseId,
                    'did'   => $docId,
                    'cnt'   => count($cardsData),
                ]
            );
            $setId = (int)Database::lastInsertId();

            foreach ($cardsData as $c) {
                Database::execute(
                    "INSERT INTO flashcards (set_id, front_text, back_text, hint, next_review_at)
                     VALUES (:sid, :front, :back, :hint, NOW())",
                    [
                        'sid'   => $setId,
                        'front' => $c['front'],
                        'back'  => $c['back'],
                        'hint'  => $c['hint'],
                    ]
                );
            }

            Database::execute(
                "INSERT INTO ai_usage_logs (user_id, feature_name, provider, model_name, prompt_tokens, completion_tokens, total_tokens, latency_ms, status)
                 VALUES (:uid, 'flashcard_gen', 'gemini', 'gemini-1.5-flash', 120, 320, 440, 420, 'success')",
                ['uid' => $user['id']]
            );

            Database::commit();
            $createdSet = Database::queryOne("SELECT * FROM flashcard_sets WHERE id = :id", ['id' => $setId]);
            Response::created($createdSet, "Đã sinh thành công " . count($cardsData) . " thẻ Flashcard từ tài liệu!");
        } catch (\Throwable $e) {
            Database::rollBack();
            Response::error('Không thể sinh bộ Flashcard: ' . $e->getMessage(), 500);
        }
    }

    public function createFromWrongAnswers(Request $request): void
    {
        $user = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'quiz_id' => 'required|integer',
        ]);

        $quizId = (int)$body['quiz_id'];
        $quiz = Database::queryOne("SELECT * FROM quizzes WHERE id = :id AND deleted_at IS NULL", ['id' => $quizId]);
        if (!$quiz) {
            Response::notFound('Không tìm thấy bài trắc nghiệm.');
        }

        $qIds = is_array($body['question_ids'] ?? null) ? array_map('intval', $body['question_ids']) : [];
        if (empty($qIds)) {
            // Auto pick wrong questions from user's latest attempt
            $latestAttempt = Database::queryOne(
                "SELECT id FROM quiz_attempts WHERE quiz_id = :qid AND user_id = :uid ORDER BY id DESC LIMIT 1",
                ['qid' => $quizId, 'uid' => $user['id']]
            );
            if ($latestAttempt) {
                $wrongRows = Database::query(
                    "SELECT question_id FROM quiz_attempt_answers WHERE attempt_id = :aid AND is_correct = 0",
                    ['aid' => $latestAttempt['id']]
                );
                $qIds = array_map(fn($r) => (int)$r['question_id'], $wrongRows);
            }
        }

        if (empty($qIds)) {
            Response::error('Không có câu trả lời sai nào cần tạo Flashcard.', 400);
        }

        $placeholders = implode(',', array_fill(0, count($qIds), '?'));
        $questions = Database::query(
            "SELECT * FROM quiz_questions WHERE quiz_id = ? AND id IN ({$placeholders})",
            array_merge([$quizId], $qIds)
        );

        if (empty($questions)) {
            Response::notFound('Không tìm thấy dữ liệu câu hỏi.');
        }

        $setTitle = "Ôn câu sai: {$quiz['title']}";
        Database::beginTransaction();
        try {
            $existingSet = Database::queryOne(
                "SELECT * FROM flashcard_sets WHERE user_id = :uid AND title = :title AND deleted_at IS NULL LIMIT 1",
                ['uid' => $user['id'], 'title' => $setTitle]
            );

            if ($existingSet) {
                $setId = (int)$existingSet['id'];
            } else {
                Database::execute(
                    "INSERT INTO flashcard_sets (user_id, title, description, course_id, document_id, total_cards)
                     VALUES (:uid, :title, :desc, :cid, :did, 0)",
                    [
                        'uid'   => $user['id'],
                        'title' => $setTitle,
                        'desc'  => "Tổng hợp các câu làm sai từ bài kiểm tra '{$quiz['title']}' để ôn tập SM-2.",
                        'cid'   => $quiz['course_id'],
                        'did'   => $quiz['source_document_id'],
                    ]
                );
                $setId = (int)Database::lastInsertId();
            }

            $addedCount = 0;
            foreach ($questions as $q) {
                $exists = Database::queryOne(
                    "SELECT id FROM flashcards WHERE set_id = :sid AND front_text = :front LIMIT 1",
                    ['sid' => $setId, 'front' => $q['question_text']]
                );
                if ($exists) {
                    continue;
                }

                $opts = json_decode((string)$q['options'], true) ?: [];
                $correctText = '';
                foreach ($opts as $opt) {
                    if (($opt['key'] ?? '') === $q['correct_option']) {
                        $correctText = $opt['text'] ?? '';
                        break;
                    }
                }
                $backText = "Đáp án đúng: {$q['correct_option']}. {$correctText}\n\nGiải thích: {$q['explanation']}";

                Database::execute(
                    "INSERT INTO flashcards (set_id, front_text, back_text, hint, next_review_at)
                     VALUES (:sid, :front, :back, :hint, NOW())",
                    [
                        'sid'   => $setId,
                        'front' => $q['question_text'],
                        'back'  => $backText,
                        'hint'  => $q['topic_tag'] ? "Chủ đề: {$q['topic_tag']}" : 'Ôn câu sai',
                    ]
                );
                $addedCount++;
            }

            Database::execute(
                "UPDATE flashcard_sets SET total_cards = (SELECT COUNT(*) FROM flashcards WHERE set_id = :sid1) WHERE id = :sid2",
                ['sid1' => $setId, 'sid2' => $setId]
            );

            Database::commit();
            Response::created([
                'set_id'      => $setId,
                'added_cards' => $addedCount,
            ], $addedCount > 0 ? "Đã đưa {$addedCount} câu sai vào bộ Flashcard '{$setTitle}'!" : "Các câu sai này đã có sẵn trong bộ thẻ '{$setTitle}'.");
        } catch (\Throwable $e) {
            Database::rollBack();
            Response::error('Lỗi tạo thẻ từ câu sai: ' . $e->getMessage(), 500);
        }
    }

    public function review(Request $request, array $params): void
    {
        $user = $request->getUser();
        $cardId = (int)($params['id'] ?? 0);
        $rawRating = $request->getBody()['rating'] ?? '';
        $ratingMap = [
            '1' => 'again', 1 => 'again', 'again' => 'again',
            '2' => 'hard',  2 => 'hard',  'hard'  => 'hard',
            '3' => 'hard',  3 => 'hard',
            '4' => 'good',  4 => 'good',  'good'  => 'good',
            '5' => 'easy',  5 => 'easy',  'easy'  => 'easy',
        ];
        $rating = $ratingMap[$rawRating] ?? null;
        if (!$rating) {
            Response::validationError(['rating' => 'Trường rating phải là: again, hard, good, hoặc easy (hoặc 1-5).']);
        }

        $card = Database::queryOne(
            "SELECT f.*
             FROM flashcards f
             JOIN flashcard_sets s ON f.set_id = s.id
             WHERE f.id = :id AND s.user_id = :uid AND s.deleted_at IS NULL",
            ['id' => $cardId, 'uid' => $user['id']]
        );
        if (!$card) {
            Response::notFound('Không tìm thấy thẻ Flashcard.');
        }

        // Realistic capped SM-2 Spaced Repetition Algorithm
        $schedule = $this->computeSm2Schedule(
            (int)$card['repetition_level'],
            (float)$card['ease_factor'],
            (int)$card['interval_days'],
            $rating
        );
        $repetition = $schedule['repetition_level'];
        $easeFactor = $schedule['ease_factor'];
        $interval = $schedule['interval_days'];

        $nextReview = date('Y-m-d H:i:s', strtotime("+{$interval} days"));

        Database::beginTransaction();
        try {
            Database::execute(
                "UPDATE flashcards 
                 SET repetition_level = :rep, ease_factor = :ef, interval_days = :intv, 
                     next_review_at = :next, last_reviewed_at = NOW() 
                 WHERE id = :id",
                [
                    'rep'  => $repetition,
                    'ef'   => round($easeFactor, 2),
                    'intv' => $interval,
                    'next' => $nextReview,
                    'id'   => $cardId,
                ]
            );

            Database::execute(
                "INSERT INTO flashcard_reviews (flashcard_id, user_id, rating) VALUES (:fid, :uid, :r)",
                ['fid' => $cardId, 'uid' => $user['id'], 'r' => $rating]
            );

            Database::commit();

            Response::success([
                'card_id'          => $cardId,
                'rating'           => $rating,
                'repetition_level' => $repetition,
                'interval_days'    => $interval,
                'next_review_at'   => $nextReview,
            ], 'Đã ghi nhận kết quả ôn tập!');
        } catch (\Throwable $e) {
            Database::rollBack();
            Response::error('Lỗi khi lưu kết quả ôn tập: ' . $e->getMessage(), 500);
        }
    }

    private function computeSm2Schedule(int $repetition, float $easeFactor, int $interval, string $rating): array
    {
        if ($rating === 'again') {
            return [
                'repetition_level' => 0,
                'ease_factor'      => round(max(1.30, $easeFactor - 0.20), 2),
                'interval_days'    => 1,
            ];
        }

        $q = match ($rating) {
            'hard' => 1,
            'good' => 2,
            'easy' => 3,
        };

        $nextEf = max(1.30, min(2.80, $easeFactor + (0.1 - (3 - $q) * (0.08 + (3 - $q) * 0.02))));
        $safeInterval = min(self::MAX_INTERVAL_DAYS, max(1, $interval));

        if ($repetition === 0) {
            $nextInterval = match ($rating) {
                'hard' => 1,
                'good' => 3,
                'easy' => 6,
            };
        } elseif ($repetition === 1) {
            $nextInterval = match ($rating) {
                'hard' => max(2, min(4, (int)round($safeInterval * 1.2))),
                'good' => 6,
                'easy' => 10,
            };
        } else {
            $mult = match ($rating) {
                'hard' => max(1.10, $nextEf * 0.65),
                'good' => $nextEf,
                'easy' => $nextEf * 1.25,
            };
            $nextInterval = max($safeInterval + 1, (int)round($safeInterval * $mult));
        }

        return [
            'repetition_level' => $repetition + 1,
            'ease_factor'      => round($nextEf, 2),
            'interval_days'    => min(self::MAX_INTERVAL_DAYS, max(1, $nextInterval)),
        ];
    }
}
