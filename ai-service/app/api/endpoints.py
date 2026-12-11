from fastapi import APIRouter, Header, HTTPException, Depends
from pydantic import BaseModel
from typing import List, Optional, Dict, Any
from app.core.config import AI_INTERNAL_KEY
from app.services.text_extractor import TextExtractor
from app.services.chunker import Chunker
from app.services.vector_store import VectorStore
from app.providers.gemini_provider import GeminiProvider

router = APIRouter()
vector_store = VectorStore()
provider = GeminiProvider()

def verify_internal_token(x_internal_secret_key: Optional[str] = Header(None)):
    if x_internal_secret_key != AI_INTERNAL_KEY:
        raise HTTPException(status_code=403, detail="Forbidden: Invalid internal token")

class ProcessDocRequest(BaseModel):
    document_id: int
    file_path: str
    file_type: str

class RAGQueryRequest(BaseModel):
    question: str
    document_ids: Optional[List[int]] = None
    learning_mode: str = "document"
    top_k: int = 5

class QuizGenRequest(BaseModel):
    topic_or_context: str
    total_questions: int = 10
    difficulty: str = "medium"

class ExtractTextRequest(BaseModel):
    file_path: str
    file_type: str

@router.get("/internal/v1/health")
def health():
    return {
        "status": "healthy",
        "service": "StudyMate AI FastAPI Service",
        "provider": "Gemini 1.5",
        "vector_store": "ChromaDB Persistent",
    }

@router.post("/internal/v1/documents/process", dependencies=[Depends(verify_internal_token)])
def process_document(req: ProcessDocRequest):
    try:
        pages = TextExtractor.extract(req.file_path, req.file_type)
        chunks = Chunker.chunk_pages(pages)

        # Generate embeddings
        texts = [c["chunk_text"] for c in chunks]
        embeddings = provider.generate_embeddings(texts) if texts else []

        # Store in ChromaDB
        if chunks and embeddings:
            vector_store.add_chunks(req.document_id, chunks, embeddings)

        return {
            "success": True,
            "document_id": req.document_id,
            "total_pages": len(pages),
            "chunks_count": len(chunks),
            "chunks": chunks[:80], # persist up to 80 chunks in MySQL callback
        }
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

@router.post("/internal/v1/rag-query", dependencies=[Depends(verify_internal_token)])
def rag_query(req: RAGQueryRequest):
    try:
        # 1. Embed query
        q_embeddings = provider.generate_embeddings([req.question])
        q_vec = q_embeddings[0] if q_embeddings else []

        # 2. Search ChromaDB
        matches = vector_store.search_similar(q_vec, req.document_ids, req.top_k)

        # 3. Build prompt & citations
        citations = []
        context_snippets = []
        for m in matches:
            if m["similarity"] >= 0.55:
                context_snippets.append(f"[Trang {m['page_number']}]: {m['text']}")
                citations.append({
                    "document_id": m["document_id"],
                    "page_number": m["page_number"],
                    "chunk_id": m["chroma_id"],
                    "similarity": m["similarity"],
                })

        context_str = "\n\n".join(context_snippets)

        # 4. Generate Answer
        if req.learning_mode == "exercise_tutor":
            system_instruction = (
                "Bạn là gia sư AI phương pháp Socratic. "
                "Không giải hộ toàn bộ bài tập mà hướng dẫn từng bước tư duy và đặt câu hỏi gợi mở."
            )
            prompt = f"Câu hỏi bài tập: {req.question}\nNgữ cảnh tài liệu:\n{context_str}"
        else:
            system_instruction = (
                "Bạn là trợ lý học tập StudyMate AI. Hãy trả lời câu hỏi dựa trên ngữ cảnh tài liệu được cung cấp. "
                "Gắn chú thích nguồn số trang cụ thể khi trích dẫn."
            )
            prompt = f"Ngữ cảnh tài liệu:\n{context_str}\n\nCâu hỏi sinh viên: {req.question}"

        answer = provider.generate_text(prompt, system_instruction)

        return {
            "success": True,
            "answer": answer,
            "citations": citations,
            "is_document_based": len(citations) > 0,
        }
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

@router.post("/internal/v1/generate-quiz", dependencies=[Depends(verify_internal_token)])
def generate_quiz(req: QuizGenRequest):
    try:
        has_live_key = bool((provider.api_key or "").strip())
        questions = provider.generate_structured_quiz(req.topic_or_context, req.total_questions, req.difficulty)
        return {
            "success": True,
            "is_fallback": not has_live_key,
            "total_questions": len(questions),
            "questions": questions,
        }
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

@router.post("/internal/v1/extract-text", dependencies=[Depends(verify_internal_token)])
def extract_text_for_exam(req: ExtractTextRequest):
    try:
        res = TextExtractor.extract_for_exam(req.file_path, req.file_type)
        return {
            "success": True,
            "text": res["text"],
            "total_pages": res["total_pages"],
        }
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))
