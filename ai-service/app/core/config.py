import os
from pathlib import Path
from dotenv import load_dotenv

# Load root .env or local .env
root_env = Path(__file__).resolve().parents[3] / ".env"
if root_env.exists():
    load_dotenv(dotenv_path=root_env)
else:
    load_dotenv()

AI_INTERNAL_KEY = os.getenv("AI_INTERNAL_KEY", "sm_internal_secure_token_987654321")
GEMINI_API_KEY = os.getenv("GEMINI_API_KEY", "")
AI_DEFAULT_PROVIDER = os.getenv("AI_DEFAULT_PROVIDER", "gemini")
DEFAULT_GEMINI_MODEL = os.getenv("DEFAULT_GEMINI_MODEL", "gemini-1.5-flash")
EMBEDDING_MODEL = os.getenv("EMBEDDING_MODEL", "text-embedding-004")
CHROMA_PERSIST_DIR = str(Path(__file__).resolve().parents[2] / "chroma_data")
