# KHOTWA AI service (FastAPI). The Qwen model itself runs in the "ollama" container: see ../docker-compose.yml
FROM python:3.11-slim
WORKDIR /app/ai_service
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt
COPY *.py ./
USER 10001
EXPOSE 8001
CMD ["python", "-m", "uvicorn", "main:app", "--host", "0.0.0.0", "--port", "8001"]
