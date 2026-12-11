import sys
import os
from pathlib import Path

# Add ai-service to sys.path
ai_service_dir = Path(__file__).resolve().parents[1] / "ai-service"
sys.path.insert(0, str(ai_service_dir))

from app.services.text_extractor import TextExtractor
from app.services.chunker import Chunker
from app.services.vector_store import VectorStore
from app.providers.gemini_provider import GeminiProvider

print("=== TEST PHASE 5: PYTHON AI SERVICE & RAG ===")

# 1. Text Extractor Test
sample_file = Path(__file__).resolve().parents[1] / "storage" / "temp" / "test_doc.txt"
sample_file.parent.mkdir(parents=True, exist_ok=True)
sample_file.write_text("Chương 3: Cây AVL là cây nhị phân tự cân bằng với độ phức tạp tìm kiếm O(log N).", encoding="utf-8")

pages = TextExtractor.extract(str(sample_file), "txt")
assert len(pages) >= 1, "Page extracted"
print(f"[OK] TextExtractor: SUCCESS ({len(pages)} pages)")

# 2. Chunker Test
chunks = Chunker.chunk_pages(pages, chunk_size=100, chunk_overlap=20)
assert len(chunks) >= 1, "Chunks created"
assert "chroma_id" in chunks[0], "Chroma ID assigned"
print(f"[OK] Chunker: SUCCESS ({len(chunks)} chunks, first page={chunks[0]['page_number']})")

# 3. Provider & Embeddings Test
provider = GeminiProvider()
embeddings = provider.generate_embeddings([c["chunk_text"] for c in chunks])
assert len(embeddings) == len(chunks), "Embeddings count matches"
assert len(embeddings[0]) == 768, "768-dim embeddings generated"
print(f"[OK] GeminiProvider Embeddings: SUCCESS ({len(embeddings[0])}-dim vectors)")

# 4. Vector Store (ChromaDB) Test
vector_store = VectorStore()
vector_store.add_chunks(999, chunks, embeddings)
print("[OK] ChromaDB indexing: SUCCESS")

# 5. Semantic Search Test
q_emb = provider.generate_embeddings(["Cây AVL tìm kiếm mất bao lâu?"])
matches = vector_store.search_similar(q_emb[0], document_ids=[999], top_k=2)
assert len(matches) >= 1, "Matching chunks found"
print(f"[OK] Semantic Search in ChromaDB: SUCCESS (Top match sim={matches[0]['similarity']})")

# 6. Structured Quiz Gen Test
quiz = provider.generate_structured_quiz("Cấu trúc dữ liệu Cây AVL", 2, "medium")
assert len(quiz) >= 1, "Quiz generated"
assert "options" in quiz[0], "Options present in quiz"
print(f"[OK] Structured Quiz Generation: SUCCESS ({len(quiz)} questions generated)")

print("=== ALL PHASE 5 AI SERVICE TESTS PASSED SUCCESSFULLY ===")
