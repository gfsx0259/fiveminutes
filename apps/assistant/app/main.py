from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware

from app.api.assistant import router
from app.db.session import init_db


app = FastAPI(title="Rider assistant")
app.add_middleware(
    CORSMiddleware,
    allow_origin_regex=r"https://(admin|partner|buyer)\.(chase|marshall|e2e|rider)\.io",
    allow_credentials=True,
    allow_methods=["GET", "POST", "OPTIONS"],
    allow_headers=["*"],
)
app.include_router(router)


@app.on_event("startup")
def startup() -> None:
    init_db()
