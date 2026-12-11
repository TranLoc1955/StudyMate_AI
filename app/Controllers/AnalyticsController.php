<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;

class AnalyticsController extends Controller
{
    public function overview(Request $request): void
    {
        $user = $request->getUser();
        $uid = $user['id'];

        // Total study minutes
        $studyMinsRow = Database::queryOne("SELECT COALESCE(SUM(actual_minutes), 0) as total FROM study_sessions WHERE user_id = :uid", ['uid' => $uid]);
        $totalStudyMinutes = (int)($studyMinsRow['total'] ?? 0);

        // Past 7 days study minutes distribution
        $dailyStudy = Database::query(
            "SELECT DATE(started_at) as study_date, COALESCE(SUM(actual_minutes), 0) as minutes 
             FROM study_sessions 
             WHERE user_id = :uid AND started_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(started_at) 
             ORDER BY study_date ASC",
            ['uid' => $uid]
        );

        // Average quiz score
        $quizStats = Database::queryOne(
            "SELECT COUNT(*) as attempts, COALESCE(AVG(score), 0) as avg_score, COALESCE(MAX(score), 0) as max_score 
             FROM quiz_attempts 
             WHERE user_id = :uid",
            ['uid' => $uid]
        );

        // Tasks stats
        $taskStats = Database::queryOne(
            "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status IN ('todo', 'in_progress') THEN 1 ELSE 0 END) as pending
             FROM study_tasks 
             WHERE user_id = :uid AND deleted_at IS NULL",
            ['uid' => $uid]
        );

        // Topic mastery analytics
        $topicAnalysis = Database::query(
            "SELECT q.topic_tag, 
                    COUNT(*) as total_questions, 
                    SUM(CASE WHEN a.is_correct = 1 THEN 1 ELSE 0 END) as correct_answers
             FROM quiz_attempt_answers a
             JOIN quiz_questions q ON a.question_id = q.id
             JOIN quiz_attempts att ON a.attempt_id = att.id
             WHERE att.user_id = :uid AND q.topic_tag IS NOT NULL
             GROUP BY q.topic_tag",
            ['uid' => $uid]
        );

        $strongTopics = [];
        $weakTopics = [];
        foreach ($topicAnalysis as $ta) {
            $accuracy = ($ta['correct_answers'] / max(1, $ta['total_questions'])) * 100;
            if ($accuracy >= 75) {
                $strongTopics[] = [
                    'topic'    => $ta['topic_tag'],
                    'accuracy' => round($accuracy, 1),
                ];
            } else {
                $weakTopics[] = [
                    'topic'    => $ta['topic_tag'],
                    'accuracy' => round($accuracy, 1),
                ];
            }
        }

        // Active Goals and Roadmaps
        $activeGoals = Database::query(
            "SELECT g.*, r.title AS roadmap_title, r.total_milestones, r.completed_milestones, r.ai_adjustment_notes
             FROM learning_goals g
             LEFT JOIN learning_roadmaps r ON g.id = r.goal_id
             WHERE g.user_id = :uid AND g.status = 'active'
             ORDER BY g.id DESC LIMIT 3",
            ['uid' => $uid]
        );

        // Cross-module Action Center aggregates
        $dueFlashcardsRow = Database::queryOne(
            "SELECT COUNT(*) AS cnt
             FROM flashcards f
             JOIN flashcard_sets s ON f.set_id = s.id
             WHERE s.user_id = :uid AND s.deleted_at IS NULL AND f.next_review_at <= NOW()",
            ['uid' => $uid]
        );

        $upcomingTasks = Database::query(
            "SELECT t.id, t.title, t.priority, t.status, t.due_date, t.course_id, co.code AS course_code
             FROM study_tasks t
             LEFT JOIN courses co ON t.course_id = co.id
             WHERE t.user_id = :uid AND t.deleted_at IS NULL AND t.status IN ('todo', 'in_progress')
             ORDER BY CASE t.priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END ASC, t.due_date ASC
             LIMIT 4",
            ['uid' => $uid]
        );

        $rejectedDocsRow = Database::queryOne(
            "SELECT COUNT(*) AS cnt FROM documents WHERE user_id = :uid AND visibility = 'public_rejected' AND deleted_at IS NULL",
            ['uid' => $uid]
        );

        $latestAnnouncements = Database::query(
            "SELECT id, title, message, type, is_read, created_at
             FROM notifications
             WHERE user_id = :uid AND type = 'system'
             ORDER BY id DESC LIMIT 3",
            ['uid' => $uid]
        );

        Response::success([
            'total_study_minutes'  => $totalStudyMinutes,
            'total_study_hours'    => round($totalStudyMinutes / 60, 1),
            'daily_study'          => $dailyStudy,
            'quiz_stats'           => [
                'attempts'  => (int)$quizStats['attempts'],
                'avg_score' => round((float)$quizStats['avg_score'], 1),
                'max_score' => round((float)$quizStats['max_score'], 1),
            ],
            'task_stats'           => [
                'total'     => (int)($taskStats['total'] ?? 0),
                'completed' => (int)($taskStats['completed'] ?? 0),
                'pending'   => (int)($taskStats['pending'] ?? 0),
            ],
            'strong_topics'        => $strongTopics,
            'weak_topics'          => $weakTopics,
            'active_goals'         => $activeGoals,
            'due_flashcards_count' => (int)($dueFlashcardsRow['cnt'] ?? 0),
            'upcoming_tasks'       => $upcomingTasks,
            'rejected_docs_count'  => (int)($rejectedDocsRow['cnt'] ?? 0),
            'latest_announcements' => $latestAnnouncements,
        ]);
    }

    public function getGoals(Request $request): void
    {
        $user = $request->getUser();
        $goals = Database::query(
            "SELECT g.*, c.name AS course_name, r.id AS roadmap_id, r.total_milestones, r.completed_milestones, r.ai_adjustment_notes 
             FROM learning_goals g
             LEFT JOIN courses c ON g.course_id = c.id
             LEFT JOIN learning_roadmaps r ON g.id = r.goal_id
             WHERE g.user_id = :uid 
             ORDER BY g.id DESC",
            ['uid' => $user['id']]
        );

        // Fetch milestones for each goal's roadmap
        foreach ($goals as &$g) {
            if (!empty($g['roadmap_id'])) {
                $milestones = Database::query(
                    "SELECT * FROM roadmap_milestones WHERE roadmap_id = :rid ORDER BY milestone_order ASC",
                    ['rid' => $g['roadmap_id']]
                );
                $g['milestones'] = $milestones;
            } else {
                $g['milestones'] = [];
            }
        }

        Response::success($goals);
    }

    public function createGoal(Request $request): void
    {
        $user = $request->getUser();
        $body = $this->validate($request->getBody(), [
            'title'       => 'required|min:3|max:200',
            'target_date' => 'required',
        ]);

        Database::beginTransaction();
        try {
            $sql = "INSERT INTO learning_goals (user_id, course_id, title, target_description, target_date) 
                    VALUES (:uid, :cid, :title, :desc, :tdate)";
            
            $courseId = !empty($body['course_id']) ? (int)$body['course_id'] : null;

            Database::execute($sql, [
                'uid'   => $user['id'],
                'cid'   => $courseId,
                'title' => trim($body['title']),
                'desc'  => $body['target_description'] ?? null,
                'tdate' => date('Y-m-d', strtotime($body['target_date'])),
            ]);

            $goalId = (int)Database::lastInsertId();

            // Auto-generate AI Roadmap grounded in user's course, docs & weak topics
            $this->generateRoadmapForGoal($goalId, $user['id'], $body['title'], $courseId);

            Database::commit();

            $goal = Database::queryOne("SELECT * FROM learning_goals WHERE id = :id", ['id' => $goalId]);
            Response::created($goal, 'Thiết lập mục tiêu và tạo lộ trình AI thành công!');
        } catch (\Throwable $e) {
            Database::rollBack();
            Response::error('Lỗi khi lập mục tiêu: ' . $e->getMessage(), 500);
        }
    }

    private function generateRoadmapForGoal(int $goalId, int $userId, string $goalTitle, ?int $courseId = null): void
    {
        $courseLabel = '';
        $docHints = [];
        if ($courseId) {
            $cRow = Database::queryOne("SELECT code, name FROM courses WHERE id = :id", ['id' => $courseId]);
            if ($cRow) {
                $courseLabel = " ({$cRow['code']} - {$cRow['name']})";
            }
            $docs = Database::query(
                "SELECT d.title FROM documents d JOIN chapters ch ON d.chapter_id = ch.id
                 WHERE ch.course_id = :cid AND (d.user_id = :uid OR d.visibility = 'public_approved') AND d.deleted_at IS NULL LIMIT 2",
                ['cid' => $courseId, 'uid' => $userId]
            );
            $docHints = array_map(fn($d) => $d['title'], $docs);
        }

        $weakRows = Database::query(
            "SELECT q.topic_tag
             FROM quiz_attempt_answers a
             JOIN quiz_questions q ON a.question_id = q.id
             JOIN quiz_attempts att ON a.attempt_id = att.id
             WHERE att.user_id = :uid AND a.is_correct = 0 AND q.topic_tag IS NOT NULL
             GROUP BY q.topic_tag ORDER BY COUNT(*) DESC LIMIT 3",
            ['uid' => $userId]
        );
        $weakList = array_map(fn($w) => $w['topic_tag'], $weakRows);

        $roadmapSql = "INSERT INTO learning_roadmaps (goal_id, user_id, title, overview, total_milestones, completed_milestones, ai_adjustment_notes) 
                       VALUES (:gid, :uid, :title, :overview, 4, 0, :notes)";
        
        $overview = "Lộ trình học tập cá nhân hóa 4 giai đoạn{$courseLabel} được StudyMate AI tối ưu cho mục tiêu: '{$goalTitle}'.";
        $notes = !empty($weakList)
            ? "AI phát hiện bạn cần ưu tiên củng cố: " . implode(', ', $weakList) . ". Hãy tạo Flashcards cho các câu đã sai."
            : "AI khuyến nghị hoàn thành mỗi cột mốc kèm 1 bài kiểm tra trắc nghiệm và phiên Pomodoro 25 phút.";

        Database::execute($roadmapSql, [
            'gid'      => $goalId,
            'uid'      => $userId,
            'title'    => "Lộ trình: {$goalTitle}",
            'overview' => $overview,
            'notes'    => $notes,
        ]);

        $roadmapId = (int)Database::lastInsertId();
        $docText = !empty($docHints) ? 'Tài liệu gợi ý: ' . implode(', ', $docHints) . '. ' : '';
        $weakText = !empty($weakList) ? 'Trọng tâm lỗ hổng cần bù đắp: ' . implode(', ', $weakList) . '. ' : '';

        $milestones = [
            [
                'order' => 1,
                'title' => "Giai đoạn 1: Hệ thống hóa nền tảng{$courseLabel}",
                'desc'  => "{$docText}Đọc hiểu giáo trình, hỏi đáp với AI Assistant kèm trích dẫn và tạo bộ Flashcards SM-2.",
                'days'  => 7,
            ],
            [
                'order' => 2,
                'title' => 'Giai đoạn 2: Thực hành Pomodoro & Ghi chú chuyên sâu',
                'desc'  => 'Hoàn thành ít nhất 3 phiên tập trung Pomodoro gắn với nhiệm vụ học tập và tổng hợp ghi chú Markdown.',
                'days'  => 10,
            ],
            [
                'order' => 3,
                'title' => 'Giai đoạn 3: Kiểm tra đánh giá & Xử lý câu làm sai',
                'desc'  => "{$weakText}Làm bài Smart Quiz và chuyển toàn bộ câu sai sang Flashcards để ôn tập ngắt quãng.",
                'days'  => 7,
            ],
            [
                'order' => 4,
                'title' => 'Giai đoạn 4: Tổng ôn & Thi thử đề chính thức',
                'desc'  => 'Hoàn thành đề thi tổng hợp hoặc đề chính thức do Admin phát hành với điểm mục tiêu >= 85%.',
                'days'  => 6,
            ],
        ];

        $currentDate = new \DateTime();
        foreach ($milestones as $m) {
            $currentDate->modify("+{$m['days']} days");
            Database::execute(
                "INSERT INTO roadmap_milestones (roadmap_id, milestone_order, title, description, recommended_duration_days, status, deadline) 
                 VALUES (:rid, :order, :title, :desc, :days, 'pending', :dl)",
                [
                    'rid'   => $roadmapId,
                    'order' => $m['order'],
                    'title' => $m['title'],
                    'desc'  => $m['desc'],
                    'days'  => $m['days'],
                    'dl'    => $currentDate->format('Y-m-d'),
                ]
            );
        }
    }

    public function updateMilestone(Request $request, array $params): void
    {
        $user = $request->getUser();
        $milestoneId = (int)($params['id'] ?? 0);
        $body = $request->getBody();

        $milestone = Database::queryOne(
            "SELECT m.*, r.user_id, r.goal_id 
             FROM roadmap_milestones m 
             JOIN learning_roadmaps r ON m.roadmap_id = r.id 
             WHERE m.id = :id AND r.user_id = :uid",
            ['id' => $milestoneId, 'uid' => $user['id']]
        );

        if (!$milestone) {
            Response::notFound('Không tìm thấy cột mốc lộ trình.');
        }

        $newStatus = $body['status'] ?? 'completed';
        if (!in_array($newStatus, ['pending', 'in_progress', 'completed'])) {
            Response::unprocessable(['status' => 'Trạng thái không hợp lệ.']);
        }

        $completedAt = ($newStatus === 'completed') ? date('Y-m-d H:i:s') : null;

        Database::beginTransaction();
        try {
            Database::execute(
                "UPDATE roadmap_milestones SET status = :status, completed_at = :cat, updated_at = NOW() WHERE id = :id",
                [
                    'status' => $newStatus,
                    'cat'    => $completedAt,
                    'id'     => $milestoneId,
                ]
            );

            // Recompute roadmap progress
            $totalM = Database::queryOne("SELECT COUNT(*) as cnt FROM roadmap_milestones WHERE roadmap_id = :rid", ['rid' => $milestone['roadmap_id']])['cnt'];
            $completedM = Database::queryOne("SELECT COUNT(*) as cnt FROM roadmap_milestones WHERE roadmap_id = :rid AND status = 'completed'", ['rid' => $milestone['roadmap_id']])['cnt'];

            $progressPct = round(($completedM / max(1, $totalM)) * 100, 2);

            Database::execute(
                "UPDATE learning_roadmaps SET completed_milestones = :cm, total_milestones = :tm WHERE id = :rid",
                ['cm' => $completedM, 'tm' => $totalM, 'rid' => $milestone['roadmap_id']]
            );

            Database::execute(
                "UPDATE learning_goals SET progress_percent = :pct, status = :st WHERE id = :gid",
                [
                    'pct' => $progressPct,
                    'st'  => ($progressPct >= 100) ? 'achieved' : 'active',
                    'gid' => $milestone['goal_id'],
                ]
            );

            Database::commit();

            Response::success([
                'milestone_id' => $milestoneId,
                'status'       => $newStatus,
                'progress_pct' => $progressPct,
            ], 'Cập nhật tiến độ cột mốc thành công!');
        } catch (\Throwable $e) {
            Database::rollBack();
            Response::error('Lỗi khi cập nhật tiến độ: ' . $e->getMessage(), 500);
        }
    }

    public function deleteGoal(Request $request, array $params): void
    {
        $user = $request->getUser();
        $goalId = (int)($params['id'] ?? 0);

        $goal = Database::queryOne(
            "SELECT id FROM learning_goals WHERE id = :id AND user_id = :uid",
            ['id' => $goalId, 'uid' => $user['id']]
        );
        if (!$goal) {
            Response::notFound('Không tìm thấy mục tiêu học tập.');
        }

        Database::execute(
            "DELETE FROM learning_goals WHERE id = :id AND user_id = :uid",
            ['id' => $goalId, 'uid' => $user['id']]
        );

        Response::success(null, 'Đã xóa mục tiêu học tập.');
    }
}
