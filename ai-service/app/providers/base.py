from abc import ABC, abstractmethod
from typing import List, Dict, Any, Optional

class AIProviderInterface(ABC):
    @abstractmethod
    def generate_text(self, prompt: str, system_instruction: Optional[str] = None) -> str:
        """Generate textual response given user prompt and system instruction."""
        pass

    @abstractmethod
    def generate_embeddings(self, texts: List[str]) -> List[List[float]]:
        """Generate embedding vectors for a list of text strings."""
        pass

    @abstractmethod
    def generate_structured_quiz(self, topic_or_context: str, total_questions: int, difficulty: str) -> List[Dict[str, Any]]:
        """Generate structured quiz questions."""
        pass
