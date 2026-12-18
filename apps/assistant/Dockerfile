FROM python:3.12-slim AS prod

WORKDIR /app
COPY apps/assistant/requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt
COPY apps/assistant/app ./app
COPY apps/assistant/scripts ./scripts
COPY docs /docs
ENV DOCS_DIR=/docs
EXPOSE 8090
CMD ["uvicorn", "app.main:app", "--host", "0.0.0.0", "--port", "8090"]
