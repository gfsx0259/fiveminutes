"""Chunk interations markdown and store role-scoped embeddings."""

import re
import sys
from datetime import date
from pathlib import Path

from langchain_text_splitters import RecursiveCharacterTextSplitter

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT))

from app.ai.embeddings import embed  # noqa: E402
from app.config import settings  # noqa: E402
from app.db.models import Chunk  # noqa: E402
from app.db.session import SessionLocal, init_db  # noqa: E402


FILE_ROLES = {
    "day-15-12-2026-company-pricing.md": "admin",
    "day-15-12-2026-buyer-intake.md": "buyer",
    "day-18-11-2026-partner-cabinet.md": "partner",
    "day-20-11-2026-partner-cabinet-plan.md": "partner",
    "day-30-11-2026-postbacks.md": "partner",
    "day-30-11-2026-crm-connections-design.md": "partner",
    "day-02-12-2026-buyer-teams-and-funds.md": "buyer",
    "day-23-11-2026-shelf-age-pricing.md": "all",
    "day-11-12-2026-approvals.md": "admin",
    "day-25-11-2026-rotation-tree.md": "admin",
    "day-27-11-2026-preset-review.md": "admin",
    "day-16-11-2026.md": "all",
}

DATE = re.compile(r"day-(\d{2})-(\d{2})-(\d{4})")


def source_date(name: str) -> date | None:
    found = DATE.search(name)
    if not found:
        return None
    day, month, year = found.groups()
    return date(int(year), int(month), int(day))


def pricing_views(text: str) -> list[tuple[str, str]]:
    """Admin sees the whole note. Partner sees the discount. Buyer sees the fee and payout."""
    partner = (
        "Скидка партнёра снимается с каталожной цены leads.price_cents. "
        "Скидка зоны полки уже сидит в этой цене и второй раз не применяется. "
        "Партнёр платит = каталог − доля скидки партнёра. "
        "Своя скидка — companies.discount_percent. null и 0 значат, что скидки нет. База всегда 0%. "
        "Сумма в кабинете партнёра уже после скидки. "
        "Снимок этой суммы — lead_placements.partner_pays_cents."
    )
    buyer = (
        "Комиссия площадки — процент от того, что заплатил партнёр. "
        "Байер получает = платёж партнёра − комиссия. "
        "Своя комиссия байера — companies.markup_percent. "
        "null значит комиссию организации organizations.markup_percent. 0 — своя комиссия 0%. "
        "Доля округляется по каждому лиду."
    )
    return [("admin", text), ("partner", partner), ("buyer", buyer)]


def documents() -> list[tuple[str, str, date | None, str]]:
    folder = Path(settings.docs_dir)
    found = []
    for path in sorted(folder.glob("*.md")):
        text = path.read_text(encoding="utf-8")
        when = source_date(path.name)
        if path.name == "day-15-12-2026-company-pricing.md":
            for role, body in pricing_views(text):
                found.append((path.name, role, when, body))
            continue
        found.append((path.name, FILE_ROLES.get(path.name, "admin"), when, text))
    return found


def main() -> None:
    init_db()
    splitter = RecursiveCharacterTextSplitter(chunk_size=1000, chunk_overlap=100)
    pieces: list[tuple[str, str, date | None, str]] = []
    for name, role, when, body in documents():
        for chunk in splitter.split_text(body):
            pieces.append((name, role, when, chunk))
    vectors = embed([chunk for _, _, _, chunk in pieces]) if pieces else []
    db = SessionLocal()
    try:
        db.query(Chunk).delete()
        db.add_all(
            Chunk(source=name, role=role, source_date=when, content=chunk, embedding=vector)
            for (name, role, when, chunk), vector in zip(pieces, vectors)
        )
        db.commit()
    finally:
        db.close()
    print(f"Indexed {len(pieces)} chunks from {settings.docs_dir}")


if __name__ == "__main__":
    main()
