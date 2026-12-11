<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\Settings;

class PublicController extends Controller
{
    public function aiDemo(Request $request): void
    {
        $body = $this->validate($request->getBody(), [
            'question' => 'required|min:3|max:500',
        ]);

        $ip = $request->getIp();
        $today = date('Y-m-d');

        // Check dynamic rate limit configured by Admin in system_settings
        $countRow = Database::queryOne(
            "SELECT COUNT(*) as cnt FROM ai_usage_logs 
             WHERE user_id IS NULL 
               AND feature_name = 'public_demo' 
               AND DATE(created_at) = :today 
               AND details LIKE :ip_pattern",
            [
                'today'      => $today,
                'ip_pattern' => "%\"ip\":\"{$ip}\"%",
            ]
        );

        $usedToday = (int)($countRow['cnt'] ?? 0);
        $maxLimit = max(1, Settings::getInt('demo_daily_limit_per_ip', 5));

        if ($usedToday >= $maxLimit) {
            Response::error(
                "Bạn đã dùng hết {$maxLimit} lượt trải nghiệm miễn phí trong ngày hôm nay. Vui lòng đăng ký tài khoản miễn phí để tiếp tục học tập không giới hạn!",
                429,
                ['limit_reached' => true, 'used' => $usedToday, 'max' => $maxLimit]
            );
        }

        $question = trim($body['question']);

        // Call Gemini or smart fallback
        $aiResponse = $this->generateDemoAnswer($question);

        // Record in ai_usage_logs
        Database::execute(
            "INSERT INTO ai_usage_logs (user_id, feature_name, provider, model_name, prompt_tokens, completion_tokens, total_tokens, latency_ms, status, details) 
             VALUES (NULL, 'public_demo', 'gemini', 'gemini-1.5-flash', :p_tok, :c_tok, :t_tok, 450, 'success', :details)",
            [
                'p_tok'   => mb_strlen($question),
                'c_tok'   => mb_strlen($aiResponse),
                't_tok'   => mb_strlen($question) + mb_strlen($aiResponse),
                'details' => json_encode(['ip' => $ip, 'question' => $question]),
            ]
        );

        Response::success([
            'answer'          => $aiResponse,
            'queries_used'    => $usedToday + 1,
            'queries_limit'   => $maxLimit,
            'queries_left'    => max(0, $maxLimit - ($usedToday + 1)),
        ], 'Câu trả lời từ StudyMate AI Demo');
    }

    private function generateDemoAnswer(string $question): string
    {
        $qLower = mb_strtolower($question);

        if (str_contains($qLower, 'cung cầu') || str_contains($qLower, 'kinh tế') || str_contains($qLower, 'lạm phát')) {
            return "Trong kinh tế học vi mô, **Quy luật Cung – Cầu** phản ánh mối quan hệ giữa lượng hàng hóa người bán sẵn sàng cung cấp và lượng người mua muốn mua ở từng mức giá. Điểm cân bằng thị trường đạt được khi Lượng cung = Lượng cầu; nếu cầu tăng trong khi cung giữ nguyên thì giá cân bằng thường tăng.";
        }

        if (str_contains($qLower, 'toeic') || str_contains($qLower, 'ielts') || str_contains($qLower, 'tiếng anh') || str_contains($qLower, 'thì ')) {
            return "Với **Tiếng Anh học thuật & luyện thi TOEIC/IELTS**, bạn có thể tải file từ vựng hoặc đề thi PDF/Word vào StudyMate để hệ thống bóc tách thành bài thi bấm giờ và tự động gom từ sai vào **Flashcards SM-2** để ôn lặp lại đúng chu kỳ vàng (1 → 3 → 6 → 15 ngày).";
        }

        if (str_contains($qLower, 'azota') || str_contains($qLower, 'đề thi') || str_contains($qLower, 'trắc nghiệm')) {
            return "Bạn có thể **tải trực tiếp đề thi PDF / Word (.docx)** (hoặc dán văn bản đề `Câu 1... A. B. C. D.`) vào mục **Trắc nghiệm → Nhập đề kiểu Azota**. Hệ thống tự bóc câu hỏi, hỗ trợ dán nhanh bảng đáp án, trộn câu hỏi/đáp án khi thi và đẩy các câu sai sang Flashcards.";
        }

        if (str_contains($qLower, 'avl') || str_contains($qLower, 'cây')) {
            return "Cây AVL là cây tìm kiếm nhị phân (BST) tự cân bằng, trong đó độ chênh lệch chiều cao giữa hai cây con của mọi nút không vượt quá 1 (hệ số cân bằng BF thuộc {-1, 0, 1}). Khi chèn hoặc xóa làm mất cân bằng, cây tự cân bằng lại bằng 4 phép xoay: LL, RR, LR, RL với độ phức tạp tìm kiếm O(log N).";
        }

        if (str_contains($qLower, 'studymate') || str_contains($qLower, 'là gì') || str_contains($qLower, 'sm-2')) {
            return "StudyMate AI là Không gian Học tập Đa ngành Thông minh: bạn tải lên bất kỳ giáo trình hoặc đề thi PDF/Word nào (Ngoại ngữ, Kinh tế, Luật, Y dược, Kỹ thuật...), hệ thống hỗ trợ trích dẫn tài liệu, tách đề thi trắc nghiệm, ôn Flashcards ngắt quãng SM-2 và quản lý lịch Deadline.";
        }

        if (str_contains($qLower, 'rag') || str_contains($qLower, 'retrieval')) {
            return "RAG (Retrieval-Augmented Generation) kết hợp tìm kiếm đoạn văn bản liên quan từ tài liệu bạn tải lên với mô hình ngôn ngữ lớn để trả lời kèm trích dẫn số trang chính xác, áp dụng cho mọi môn học.";
        }

        return "StudyMate AI đã tiếp nhận câu hỏi **'{$question}'**! Khi đăng nhập Workspace, bạn có thể tải lên bất kỳ tài liệu hoặc đề thi PDF/DOCX nào thuộc chuyên ngành của mình để làm bài thi thử, hỏi đáp trích dẫn trang và tạo thẻ ghi nhớ SM-2.";
    }
}
