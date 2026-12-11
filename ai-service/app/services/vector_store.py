import chromadb
from chromadb.config import Settings
from typing import List, Dict, Any, Optional
from app.core.config import CHROMA_PERSIST_DIR

class VectorStore:
    def __init__(self, persist_dir: Optional[str] = None):
        self.persist_dir = persist_dir or CHROMA_PERSIST_DIR
        self.client = chromadb.PersistentClient(path=self.persist_dir)
        self.collection = self.client.get_or_create_collection(
            name="studymate_docs",
            metadata={"hnsw:space": "cosine"}
        )

    def add_chunks(
        self,
        document_id: int,
        chunks: List[Dict[str, Any]],
        embeddings: List[List[float]]
    ) -> None:
        """Add chunks and embeddings into ChromaDB collection."""
        if not chunks:
            return

        ids = [c["chroma_id"] for c in chunks]
        documents = [c["chunk_text"] for c in chunks]
        metadatas = [
            {
                "document_id": document_id,
                "chunk_index": c["chunk_index"],
                "page_number": c["page_number"],
            }
            for c in chunks
        ]

        self.collection.upsert(
            ids=ids,
            embeddings=embeddings,
            documents=documents,
            metadatas=metadatas
        )

    def search_similar(
        self,
        query_embedding: List[float],
        document_ids: Optional[List[int]] = None,
        top_k: int = 5
    ) -> List[Dict[str, Any]]:
        """Search similar chunks with optional document_id filter."""
        where_filter = None
        if document_ids:
            if len(document_ids) == 1:
                where_filter = {"document_id": document_ids[0]}
            else:
                where_filter = {"document_id": {"$in": document_ids}}

        results = self.collection.query(
            query_embeddings=[query_embedding],
            n_results=top_k,
            where=where_filter
        )

        matches = []
        if results and results.get("ids") and results["ids"][0]:
            ids = results["ids"][0]
            docs = results["documents"][0] if results.get("documents") else []
            metadatas = results["metadatas"][0] if results.get("metadatas") else []
            distances = results["distances"][0] if results.get("distances") else []

            for i in range(len(ids)):
                dist = distances[i] if i < len(distances) else 0.5
                sim = max(0.0, 1.0 - float(dist))
                meta = metadatas[i] if i < len(metadatas) else {}

                matches.append({
                    "chroma_id": ids[i],
                    "text": docs[i] if i < len(docs) else "",
                    "document_id": meta.get("document_id"),
                    "page_number": meta.get("page_number", 1),
                    "chunk_index": meta.get("chunk_index", 0),
                    "similarity": round(sim, 3),
                })

        return matches
