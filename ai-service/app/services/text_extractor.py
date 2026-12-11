import os
from typing import List, Dict, Any
from pypdf import PdfReader
from docx import Document

class TextExtractor:
    @staticmethod
    def extract(file_path: str, file_type: str) -> List[Dict[str, Any]]:
        """
        Extract text from file and return list of page-segmented objects:
        [{"page_number": 1, "text": "Page content..."}, ...]
        """
        if not os.path.exists(file_path):
            raise FileNotFoundError(f"File not found: {file_path}")

        ext = file_type.lower().lstrip(".")
        pages_data: List[Dict[str, Any]] = []

        if ext == "pdf":
            try:
                reader = PdfReader(file_path)
                for idx, page in enumerate(reader.pages):
                    page_text = page.extract_text() or ""
                    pages_data.append({
                        "page_number": idx + 1,
                        "text": page_text.strip(),
                    })
            except Exception as e:
                pages_data.append({"page_number": 1, "text": f"PDF parse fallback: {str(e)}"})

        elif ext == "docx":
            try:
                doc = Document(file_path)
                full_text = "\n".join([p.text for p in doc.paragraphs if p.text])
                pages_data.append({"page_number": 1, "text": full_text})
            except Exception as e:
                pages_data.append({"page_number": 1, "text": f"DOCX parse fallback: {str(e)}"})

        elif ext == "txt":
            try:
                with open(file_path, "r", encoding="utf-8", errors="ignore") as f:
                    content = f.read()
                pages_data.append({"page_number": 1, "text": content})
            except Exception as e:
                pages_data.append({"page_number": 1, "text": f"TXT read error: {str(e)}"})

        else:
            pages_data.append({
                "page_number": 1,
                "text": f"Tài liệu học tập định dạng {ext}."
            })

        # Ensure at least 1 page item
        if not pages_data:
            pages_data.append({"page_number": 1, "text": "Nội dung tệp rỗng."})

        return pages_data

    @staticmethod
    def extract_for_exam(file_path: str, file_type: str) -> Dict[str, Any]:
        """
        Extract full continuous text optimized for quiz/exam parsing.
        For DOCX files, underlines/highlight/non-black colored option runs emit '[MARKED_CORRECT]'.
        """
        if not os.path.exists(file_path):
            raise FileNotFoundError(f"File not found: {file_path}")

        ext = file_type.lower().lstrip(".")
        if ext == "docx":
            try:
                doc = Document(file_path)
                lines: List[str] = []

                def extract_para_text(p) -> str:
                    parts: List[str] = []
                    marked = False
                    for run in p.runs:
                        t = run.text or ""
                        if not t:
                            continue
                        is_underlined = bool(run.underline)
                        is_highlighted = run.font.highlight_color is not None
                        rgb = run.font.color.rgb if (run.font and run.font.color) else None
                        is_colored = rgb is not None and str(rgb).upper() not in ("000000", "AUTO")
                        if is_underlined or is_highlighted or is_colored:
                            marked = True
                        parts.append(t)
                    line = "".join(parts).strip()
                    if line and marked:
                        return f"[MARKED_CORRECT] {line}"
                    return line

                for p in doc.paragraphs:
                    txt = extract_para_text(p)
                    if txt:
                        lines.append(txt)
                for table in doc.tables:
                    for row in table.rows:
                        row_cells = []
                        for cell in row.cells:
                            c_txt = " ".join([extract_para_text(p) for p in cell.paragraphs if p.text.strip()])
                            if c_txt:
                                row_cells.append(c_txt)
                        if row_cells:
                            lines.append(" | ".join(row_cells))

                return {"text": "\n".join(lines), "total_pages": 1}
            except Exception as e:
                return {"text": f"DOCX extract error: {str(e)}", "total_pages": 1}

        pages = TextExtractor.extract(file_path, ext)
        return {
            "text": "\n".join([p["text"] for p in pages if p.get("text")]),
            "total_pages": len(pages),
        }
