from datetime import date

from sqlalchemy import case, select
from sqlalchemy.orm import Session

from app.ai.embeddings import embed
from app.config import settings
from app.db.models import Chunk


def _preferred_source(question: str) -> str | None:
    text = question.lower()
    if any(word in text for word in ("комисс", "скидк", "markup", "discount", "commission", "fee")):
        return "day-15-12-2026-company-pricing.md"
    if any(word in text for word in ("слать", "is_test", "/v1/lead", "send a lead", "send lead", "intake")):
        return "day-15-12-2026-buyer-intake.md"
    return None


def _roles(role: str) -> list[str]:
    if role in {"all", "admin"}:
        return ["all", "admin", "partner", "buyer"]
    return ["all", role]


def _guide(db: Session, vector: list[float], role: str, top_k: int) -> list[dict]:
    distance = Chunk.embedding.cosine_distance(vector)
    ranked = distance - case((Chunk.role == role, settings.own_role_bonus), else_=0.0)
    query = (
        select(Chunk.source, Chunk.role, Chunk.page, Chunk.title, Chunk.content, distance.label("dist"))
        .where(Chunk.kind == "guide")
        .where(Chunk.role.in_(_roles(role)))
        .where(distance <= settings.guide_max_distance)
        .order_by(ranked)
        .limit(top_k)
    )
    return [
        {"source": row.source, "date": None, "role": row.role, "page": row.page, "title": row.title, "content": row.content}
        for row in db.execute(query).all()
    ]


def search(db: Session, question: str, role: str, top_k: int = 4) -> list[dict]:
    vector = embed([question])[0]
    guide = _guide(db, vector, role, top_k)
    if guide:
        return guide
    distance = Chunk.embedding.cosine_distance(vector)
    roles = ["all", role] if role != "all" else ["all", "admin", "partner", "buyer"]
    source = _preferred_source(question)
    query = (
        select(Chunk.source, Chunk.source_date, Chunk.role, Chunk.content, distance.label("dist"))
        .where(Chunk.kind == "note")
        .where(Chunk.role.in_(roles))
        .where(distance <= settings.max_distance)
    )
    if source:
        query = query.where(Chunk.source == source)
    rows = db.execute(query.order_by(distance).limit(top_k * 2)).all()
    if not rows:
        return []
    # A later note wins when it is nearly as close as the nearest chunk.
    nearest = rows[0].dist
    close = [row for row in rows if row.dist <= nearest + 0.06]
    close.sort(key=lambda row: (row.source_date or date.min, -row.dist), reverse=True)
    return [
        {
            "source": row.source,
            "date": row.source_date.isoformat() if isinstance(row.source_date, date) else None,
            "role": row.role,
            "content": row.content,
        }
        for row in close[:top_k]
    ]


def later_source_wins(chunks: list[dict]) -> list[dict]:
    """When two notes disagree, the later filename date is the one to quote."""
    return sorted(chunks, key=lambda chunk: chunk.get("date") or "", reverse=True)
