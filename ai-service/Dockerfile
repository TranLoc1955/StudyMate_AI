# ==============================================================================
# StudyMate AI - Python FastAPI AI Microservice Dockerfile
# Compatible with: Render, Railway, Koyeb, Fly.io, or Docker Container
# ==============================================================================

FROM python:3.11-slim

# Avoid writing .pyc files and enable unbuffered output
ENV PYTHONDONTWRITEBYTECODE=1
ENV PYTHONUNBUFFERED=1

WORKDIR /app

# Install system dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    build-essential \
    curl \
    && rm -rf /var/lib/apt/lists/*

# Install python dependencies
COPY requirements.txt /app/
RUN pip install --no-cache-dir -r requirements.txt

# Copy microservice source code
COPY . /app/

# Ensure persistent directory for ChromaDB exists
RUN mkdir -p /app/chroma_data

# Port configuration (reads $PORT dynamically or defaults to 8000)
ENV PORT=8000
EXPOSE 8000

# Start Uvicorn ASGI server
CMD ["sh", "-c", "uvicorn main:app --host 0.0.0.0 --port ${PORT:-8000}"]
