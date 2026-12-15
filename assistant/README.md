# Cabinet assistant

`POST /assistant` on `api.<apex>`. Traefik sends only that path here. The rest of `api.<apex>` stays the PHP API.

The service forwards the browser `Cookie` to the existing PHP routes. It has no login and no API key of its own. Answers come from `qwen2.5:7b` on local Ollama. Notes are chunked from `interations/*.md` with `nomic-embed-text` into this service's own Postgres.

```bash
ollama pull qwen2.5:7b
ollama pull nomic-embed-text
cp .env.example .env
docker compose up -d postgres
python -m venv .venv && . .venv/bin/activate
pip install -r requirements.txt
python scripts/index_documents.py
uvicorn app.main:app --port 8090
```

`docker compose up` also starts the API container and registers `PathPrefix(/assistant)` on the api hosts. Ollama on the host listens on `127.0.0.1:11434`; the `ollama` service forwards `172.17.0.1:11435` to it so the container can reach the model.
