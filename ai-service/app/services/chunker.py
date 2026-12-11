import uuid
from typing import List, Dict, Any

class Chunker:
    @staticmethod
    def chunk_pages(
        pages_data: List[Dict[str, Any]],
        chunk_size: int = 800,
        chunk_overlap: int = 150
    ) -> List[Dict[str, Any]]:
        """
        Segment page texts into overlapping chunks with metadata.
        """
        chunks = []
        global_index = 0

        for p in pages_data:
            page_num = p["page_number"]
            text = p["text"]

            if not text:
                continue

            # Split text by paragraphs or length
            start = 0
            text_len = len(text)

            while start < text_len:
                end = min(start + chunk_size, text_len)
                chunk_slice = text[start:end].strip()

                if chunk_slice:
                    chunks.append({
                        "chunk_index": global_index,
                        "page_number": page_num,
                        "chunk_text": chunk_slice,
                        "token_count": max(1, len(chunk_slice) // 4),
                        "chroma_id": str(uuid.uuid4()),
                    })
                    global_index += 1

                if end >= text_len:
                    break

                start += (chunk_size - chunk_overlap)

        return chunks
