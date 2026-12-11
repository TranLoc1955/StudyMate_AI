<?php
namespace App\Core;

/**
 * ExamParser - Extracts structured MCQs (Questions, Options A-D, Answer Keys, Explanations)
 * from PDF, DOCX, TXT files or raw pasted text in an Azota-like multi-disciplinary workflow.
 */
class ExamParser
{
    public static function extractTextFromFile(string $filePath, string $ext): string
    {
        $ext = strtolower(ltrim($ext, '.'));

        // Prefer Python FastAPI extractor (uses pypdf & python-docx with underline/color detection)
        $aiRes = AiClient::postJson('/internal/v1/extract-text', [
            'file_path' => $filePath,
            'file_type' => $ext,
        ], 5000);

        if ($aiRes && !empty($aiRes['success']) && !empty(trim((string)($aiRes['text'] ?? '')))) {
            return (string)$aiRes['text'];
        }

        // Pure PHP fallback extraction
        if ($ext === 'txt') {
            return (string)@file_get_contents($filePath);
        }

        if ($ext === 'docx') {
            return self::extractDocxViaPhp($filePath);
        }

        if ($ext === 'pdf') {
            $content = (string)@file_get_contents($filePath);
            if (preg_match_all('/\((.*?)\)Tj/s', $content, $m) && !empty($m[1])) {
                return implode("\n", $m[1]);
            }
        }

        return '';
    }

    private static function extractDocxViaPhp(string $filePath): string
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return '';
        }
        $xmlContent = $zip->getFromName('word/document.xml');
        $zip->close();
        if (!$xmlContent) {
            return '';
        }

        $dom = new \DOMDocument();
        if (!@$dom->loadXML($xmlContent)) {
            return strip_tags($xmlContent);
        }

        $lines = [];
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $paragraphs = $xpath->query('//w:p');
        if ($paragraphs) {
            foreach ($paragraphs as $p) {
                $textParts = [];
                $marked = false;
                $runs = $xpath->query('.//w:r', $p);
                if ($runs) {
                    foreach ($runs as $r) {
                        $t = '';
                        $tNodes = $xpath->query('.//w:t', $r);
                        if ($tNodes) {
                            foreach ($tNodes as $tn) {
                                $t .= $tn->nodeValue;
                            }
                        }
                        if ($t === '') {
                            continue;
                        }
                        $uNode = $xpath->query('./w:rPr/w:u', $r);
                        $hiNode = $xpath->query('./w:rPr/w:highlight', $r);
                        $colNode = $xpath->query('./w:rPr/w:color', $r);
                        if (($uNode && $uNode->length > 0 && $uNode->item(0)->getAttribute('w:val') !== 'none')
                            || ($hiNode && $hiNode->length > 0)) {
                            $marked = true;
                        }
                        if ($colNode && $colNode->length > 0) {
                            $val = strtoupper((string)$colNode->item(0)->getAttribute('w:val'));
                            if ($val !== '' && $val !== '000000' && $val !== 'AUTO') {
                                $marked = true;
                            }
                        }
                        $textParts[] = $t;
                    }
                }
                $line = trim(implode('', $textParts));
                if ($line !== '') {
                    $lines[] = $marked ? "[MARKED_CORRECT] {$line}" : $line;
                }
            }
        }
        return implode("\n", $lines);
    }

    public static function parse(string $rawText): array
    {
        $text = str_replace(["\r\n", "\r", "\xC2\xA0"], ["\n", "\n", ' '], $rawText);
        $text = trim($text);
        if ($text === '') {
            return [
                'questions' => [],
                'stats'     => ['total_questions' => 0, 'keys_detected' => 0, 'keys_missing' => 0, 'answer_sheet_found' => false],
            ];
        }

        // 1. Extract trailing Answer Sheet block if present (e.g. "BẢNG ĐÁP ÁN", "ĐÁP ÁN", "ANSWER KEY")
        [$bodyText, $answerSheet] = self::extractTrailingAnswerSheet($text);

        // 2. Identify question starts at beginning of lines
        $lines = explode("\n", $bodyText);
        $blocks = [];
        $currentNum = null;
        $currentLines = [];

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }

            // Clean temporary marker cleanly for header check
            $checkLine = preg_replace('/^\[MARKED_CORRECT\]\s*/', '', $line);

            // Match "Câu 1.", "Câu 1:", "Câu 1)", "Question 1:", "Bài 1.", OR "1." / "1)" when not inside an option block
            if (preg_match('/^(?:Câu(?:\s+hỏi)?|Question|Bài)\s*(\d{1,4})\s*[\)\.\:\-]\s*(.*)$/ui', $checkLine, $m)) {
                if (!empty($currentLines)) {
                    $blocks[] = ['num' => $currentNum, 'lines' => $currentLines];
                }
                $currentNum = (int)$m[1];
                $rest = trim($m[2]);
                // Clean optional redundant bank number prefix e.g. "Câu 1) 41. Nội dung" -> "Nội dung"
                $rest = preg_replace('/^\d{1,4}\.\s+(?=\S)/u', '', $rest);
                $currentLines = $rest !== '' ? [$rest] : [];
                continue;
            }

            if (preg_match('/^(\d{1,3})\s*[\.\)]\s+(.+)$/u', $checkLine, $m) && !preg_match('/^[A-D]\s*[\.\)]/u', $checkLine)) {
                if (!empty($currentLines) || $currentNum === null) {
                    if (!empty($currentLines)) {
                        $blocks[] = ['num' => $currentNum, 'lines' => $currentLines];
                    }
                    $currentNum = (int)$m[1];
                    $currentLines = [trim($m[2])];
                    continue;
                }
            }

            if ($currentNum !== null || !empty($currentLines)) {
                $currentLines[] = $line;
            }
        }
        if (!empty($currentLines)) {
            $blocks[] = ['num' => $currentNum, 'lines' => $currentLines];
        }

        // 3. Parse each question block into question_text + options A..D + detected key
        $parsedQuestions = [];
        $keysDetectedCount = 0;

        foreach ($blocks as $idx => $blk) {
            $qNumber = $blk['num'] ?: ($idx + 1);
            $parsed = self::parseSingleBlock($blk['lines'], $qNumber, $answerSheet);
            if ($parsed !== null) {
                if ($parsed['key_detected']) {
                    $keysDetectedCount++;
                }
                $parsedQuestions[] = $parsed;
            }
        }

        $total = count($parsedQuestions);
        return [
            'questions' => $parsedQuestions,
            'stats'     => [
                'total_questions'    => $total,
                'keys_detected'      => $keysDetectedCount,
                'keys_missing'       => $total - $keysDetectedCount,
                'answer_sheet_found' => !empty($answerSheet),
            ],
        ];
    }

    private static function extractTrailingAnswerSheet(string $text): array
    {
        $answerMap = [];
        $bodyText = $text;

        if (preg_match('/\n\s*(?:BẢNG\s+ĐÁP\s+ÁN|ĐÁP\s+ÁN(?:\s+THAM\s+KHẢO|\s+CHI\s+TIẾT)?|ANSWER\s+KEY)\s*[:\-]?\s*\n(.*)$/usi', $text, $match, PREG_OFFSET_CAPTURE)) {
            $sheetText = $match[1][0];
            $offset = (int)$match[0][1];
            $candidate = self::parseAnswerKeyList($sheetText);
            if (count($candidate) >= 2) {
                $answerMap = $candidate;
                $bodyText = substr($text, 0, $offset);
            }
        }

        return [$bodyText, $answerMap];
    }

    public static function parseAnswerKeyList(string $sheetText): array
    {
        $map = [];
        $cleaned = str_replace(['[MARKED_CORRECT]', '|', "\t"], ['', ' ', ' '], $sheetText);
        if (preg_match_all('/(?:Câu\s*)?(\d{1,4})\s*[\.\-\:\)\s]?\s*([ABCD])\b/ui', $cleaned, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $map[(int)$m[1]] = strtoupper($m[2]);
            }
        }
        return $map;
    }

    private static function parseSingleBlock(array $lines, int $qNumber, array $answerSheet): ?array
    {
        // Expand inline options once options start (e.g. "A. foo  B. bar  C. baz  D. qux")
        $expandedLines = [];
        $seenOptionA = false;
        foreach ($lines as $line) {
            if (!$seenOptionA && preg_match('/(?:^|\[MARKED_CORRECT\]\s*\*?|\*\s*)A\s*[\.\)]/u', $line)) {
                $seenOptionA = true;
            }
            if ($seenOptionA) {
                // Split multi-option single lines cleanly without detaching [MARKED_CORRECT] from its option letter
                $splitLine = preg_replace('/(?<!\[MARKED_CORRECT\])\s+(\*?(?:\[MARKED_CORRECT\]\s*)?[ABCD]\s*[\.\)])\s+/u', "\n$1 ", $line);
                foreach (explode("\n", (string)$splitLine) as $sub) {
                    $sub = trim($sub);
                    if ($sub !== '') {
                        $expandedLines[] = $sub;
                    }
                }
            } else {
                $expandedLines[] = $line;
            }
        }

        $qTextLines = [];
        $optionsMap = [];
        $currentOptKey = null;
        $inlineCorrect = null;
        $explanationLines = [];
        $inExplanation = false;

        foreach ($expandedLines as $line) {
            $isMarked = false;
            if (str_starts_with($line, '[MARKED_CORRECT]')) {
                $isMarked = true;
                $line = trim(substr($line, strlen('[MARKED_CORRECT]')));
            }

            if (preg_match('/^(?:Đáp án(?:\s+đúng)?|Answer|Key|Chọn)\s*[:\-]?\s*([ABCD])\b(.*)$/ui', $line, $m)) {
                $inlineCorrect = strtoupper($m[1]);
                $inExplanation = false;
                $extra = trim($m[2]);
                if ($extra !== '' && preg_match('/(?:Giải thích|Lời giải)\s*[:\-]?\s*(.+)$/ui', $extra, $em)) {
                    $explanationLines[] = trim($em[1]);
                }
                continue;
            }

            if (preg_match('/^(?:Giải thích|Lời giải|Hướng dẫn)\s*[:\-]?\s*(.+)$/ui', $line, $m)) {
                $inExplanation = true;
                $explanationLines[] = trim($m[1]);
                continue;
            }

            if ($inExplanation) {
                $explanationLines[] = $line;
                continue;
            }

            // Match Option A-D, supporting leading * or [MARKED_CORRECT]
            if (preg_match('/^(\*)?\s*([ABCD])\s*[\.\)]\s*(.*)$/u', $line, $m)) {
                $hasStar = !empty($m[1]);
                $optKey = strtoupper($m[2]);
                $optText = trim($m[3]);

                if (preg_match('/(?:\(Đúng\)|\[x\]|✔)$/ui', $optText)) {
                    $isMarked = true;
                    $optText = trim(preg_replace('/(?:\(Đúng\)|\[x\]|✔)$/ui', '', $optText));
                }
                if ($hasStar || $isMarked) {
                    $inlineCorrect = $optKey;
                }

                $currentOptKey = $optKey;
                $optionsMap[$optKey] = $optText;
                continue;
            }

            if ($currentOptKey !== null) {
                $optionsMap[$currentOptKey] = trim($optionsMap[$currentOptKey] . ' ' . $line);
            } else {
                $qTextLines[] = $line;
            }
        }

        $qText = trim(implode(' ', $qTextLines));
        if ($qText === '' || count($optionsMap) < 2) {
            return null;
        }

        // Normalize exactly A..D list
        $options = [];
        foreach (['A', 'B', 'C', 'D'] as $k) {
            if (array_key_exists($k, $optionsMap)) {
                $options[] = ['key' => $k, 'text' => $optionsMap[$k]];
            }
        }

        $resolvedKey = $inlineCorrect ?? ($answerSheet[$qNumber] ?? null);
        $keyDetected = $resolvedKey !== null && array_key_exists($resolvedKey, $optionsMap);
        if (!$keyDetected) {
            $resolvedKey = $options[0]['key'] ?? 'A';
        }

        $explanation = !empty($explanationLines)
            ? implode(' ', $explanationLines)
            : ($keyDetected
                ? "Đáp án đúng theo đề gốc là {$resolvedKey}."
                : "Đáp án tạm mặc định {$resolvedKey} do đề gốc chưa kèm bảng đáp án — bạn có thể chỉnh lại trong trình sửa đề.");

        return [
            'question_order' => $qNumber,
            'question_text'  => $qText,
            'options'        => $options,
            'correct_option' => $resolvedKey,
            'explanation'    => $explanation,
            'topic_tag'      => 'Câu ' . $qNumber,
            'key_detected'   => $keyDetected,
        ];
    }
}
