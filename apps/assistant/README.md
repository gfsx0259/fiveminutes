# Cabinet assistant

`POST /assistant` on `api.<apex>`. Traefik sends only that path here. The rest of `api.<apex>` stays the PHP API.

The service forwards the browser `Cookie` to the existing PHP routes. It has no login and no API key of its own. Answers come from `qwen2.5:7b` on local Ollama. The user guide `docs/guide/<role>/*.md` and the notes `docs/*.md` are chunked with `bge-m3` into this service's own Postgres. Search looks in the guide first and falls back to the notes. `cabinet_read` reads any page of the cabinet with the user's own session; the API decides what the user may see, the tool drops secrets and long tails.

```bash
ollama pull qwen2.5:7b
ollama pull bge-m3
cp .env.example .env
docker compose up -d postgres
python -m venv .venv && . .venv/bin/activate
pip install -r requirements.txt
python scripts/index_documents.py
uvicorn app.main:app --port 8090
```

`docker compose up` also starts the API container and registers `PathPrefix(/assistant)` on the api hosts. Ollama on the host listens on `127.0.0.1:11434`; the `ollama` service forwards `172.17.0.1:11435` to it so the container can reach the model.
