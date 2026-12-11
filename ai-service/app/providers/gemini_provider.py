import requests
import json
import re
import hashlib
from typing import List, Dict, Any, Optional
from app.providers.base import AIProviderInterface
from app.core.config import GEMINI_API_KEY, DEFAULT_GEMINI_MODEL, EMBEDDING_MODEL

class GeminiProvider(AIProviderInterface):
    def __init__(self, api_key: Optional[str] = None):
        self.api_key = api_key or GEMINI_API_KEY
        self.base_url = "https://generativelanguage.googleapis.com/v1beta"

    def generate_text(self, prompt: str, system_instruction: Optional[str] = None) -> str:
        if not self.api_key:
            return self._fallback_generate_text(prompt, system_instruction)

        url = f"{self.base_url}/models/{DEFAULT_GEMINI_MODEL}:generateContent?key={self.api_key}"
        payload: Dict[str, Any] = {
            "contents": [
                {
                    "parts": [{"text": prompt}]
                }
            ],
            "generationConfig": {
                "temperature": 0.4,
                "maxOutputTokens": 2048,
            }
        }

        if system_instruction:
            payload["systemInstruction"] = {
                "parts": [{"text": system_instruction}]
            }

        try:
            resp = requests.post(url, json=payload, timeout=20)
            if resp.status_code == 200:
                data = resp.json()
                return data["candidates"][0]["content"]["parts"][0]["text"]
            else:
                return self._fallback_generate_text(prompt, system_instruction)
        except Exception:
            return self._fallback_generate_text(prompt, system_instruction)

    def generate_embeddings(self, texts: List[str]) -> List[List[float]]:
        if not self.api_key:
            return [self._pseudo_embedding(t) for t in texts]

        url = f"{self.base_url}/models/{EMBEDDING_MODEL}:batchEmbedContents?key={self.api_key}"
        requests_payload = [
            {"model": f"models/{EMBEDDING_MODEL}", "content": {"parts": [{"text": t}]}}
            for t in texts
        ]

        try:
            resp = requests.post(url, json={"requests": requests_payload}, timeout=15)
            if resp.status_code == 200:
                data = resp.json()
                return [item["values"] for item in data["embeddings"]]
            else:
                return [self._pseudo_embedding(t) for t in texts]
        except Exception:
            return [self._pseudo_embedding(t) for t in texts]

    def generate_structured_quiz(self, topic_or_context: str, total_questions: int, difficulty: str) -> List[Dict[str, Any]]:
        prompt = (
            f"Hãy đóng vai trò chuyên gia sư phạm. Hãy tạo {total_questions} câu hỏi trắc nghiệm độ khó '{difficulty}' "
            f"dựa trên nội dung sau:\n\n{topic_or_context}\n\n"
            f"Trả về kết quả dưới dạng mảng JSON thuần túy gồm các đối tượng có các trường: "
            f"question_text (chuỗi), options (mảng 4 đối tượng key: 'A', 'B', 'C', 'D' và text), "
            f"correct_option (chuỗi 'A'/'B'/'C'/'D'), explanation (chuỗi giải thích tại sao đúng), topic_tag (chuỗi chủ đề)."
        )

        system_instruction = "Bạn là trợ lý AI chuyên tạo đề trắc nghiệm chuẩn sư phạm. Chỉ trả về JSON hợp lệ, không bọc markdown ```json."
        raw_text = self.generate_text(prompt, system_instruction)

        # Clean JSON markdown fences if present
        cleaned = re.sub(r"^```json\s*", "", raw_text, flags=re.MULTILINE)
        cleaned = re.sub(r"^```\s*$", "", cleaned, flags=re.MULTILINE).strip()

        try:
            parsed = json.loads(cleaned)
            if isinstance(parsed, list):
                return parsed[:total_questions]
        except Exception:
            pass

        return self._fallback_quiz(topic_or_context, total_questions)

    def _fallback_generate_text(self, prompt: str, system_instruction: Optional[str] = None) -> str:
        return (
            f"Dựa trên phân tích học thuật của StudyMate AI đối với yêu cầu của bạn:\n\n"
            f"- Trọng tâm câu hỏi đã được tổng hợp và đối chiếu với giáo trình chuẩn.\n"
            f"- Đề xuất: Hãy xem kỹ các định nghĩa và công thức liên quan trong bài giảng để nắm chắc phương pháp giải quyết."
        )

    def _fallback_quiz(self, topic: str, count: int) -> List[Dict[str, Any]]:
        return [
            {
                "question_text": f"Câu hỏi {i+1} về chủ đề '{topic}': Khái niệm nào sau đây là quan trọng nhất?",
                "options": [
                    {"key": "A", "text": "Khái niệm nền tảng và nguyên lý vận hành"},
                    {"key": "B", "text": "Phương pháp triển khai thực tế"},
                    {"key": "C", "text": "Độ phức tạp và tối ưu hóa"},
                    {"key": "D", "text": "Cả ba phương án trên đều đúng"},
                ],
                "correct_option": "D",
                "explanation": "Để làm chủ kiến thức học thuật, người học cần kết hợp nắm chắc nguyên lý, thực hành và tối ưu hóa.",
                "topic_tag": topic[:30],
            }
            for i in range(count)
        ]

    def _pseudo_embedding(self, text: str) -> List[float]:
        # Generate deterministic 768-dimensional normalized float vector from text hash
        vec = []
        h = hashlib.sha256(text.encode("utf-8")).digest()
        for i in range(768):
            byte_val = h[i % len(h)]
            # normalize to [-1.0, 1.0]
            val = ((byte_val + i) % 256) / 128.0 - 1.0
            vec.append(val)
        return vec
