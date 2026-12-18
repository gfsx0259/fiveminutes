"""Chunk the docs markdown and store role-scoped embeddings."""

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
from app.db.session import SessionLocal, engine, init_db  # noqa: E402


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
FRONT = re.compile(r"\A---\n(.*?)\n---\n", re.S)
CABINETS = {"partner": "Partner cabinet", "buyer": "Affiliate cabinet", "admin": "Admin panel", "all": "Rider"}
SECTION = 1200
BATCH = 32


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


def front_matter(text: str) -> tuple[dict[str, str], str]:
    found = FRONT.match(text)
    if not found:
        return {}, text
    meta = {}
    for line in found.group(1).splitlines():
        key, _, value = line.partition(":")
        meta[key.strip()] = value.strip().strip('"')
    return meta, text[found.end():]


def guide_pieces(splitter: RecursiveCharacterTextSplitter) -> list[dict]:
    folder = Path(settings.docs_dir) / "guide"
    pieces = []
    for path in sorted(folder.rglob("*.md")):
        meta, body = front_matter(path.read_text(encoding="utf-8"))
        role = meta.get("role") or "all"
        title = meta.get("title") or path.stem
        heading = f"{CABINETS.get(role, 'Rider')} — {title}"
        for block in re.split(r"(?m)^## ", body):
            block = block.strip()
            if not block:
                continue
            name, _, rest = block.partition("\n")
            section = name.lstrip("# ").strip()
            prefix = heading if section == title else f"{heading} — {section}"
            text = rest.strip() if section != title else block.partition("\n")[2].strip() or block
            parts = splitter.split_text(text) if len(text) > SECTION else [text]
            for part in parts:
                pieces.append({
                    "source": str(path.relative_to(folder)),
                    "role": role,
                    "kind": "guide",
                    "page": meta.get("page") or "",
                    "title": title,
                    "date": None,
                    "content": f"{prefix}\n{part}",
                })
    return pieces


def note_pieces(splitter: RecursiveCharacterTextSplitter) -> list[dict]:
    return [
        {"source": name, "role": role, "kind": "note", "page": "", "title": "", "date": when, "content": chunk}
        for name, role, when, body in documents()
        for chunk in splitter.split_text(body)
    ]


def main() -> None:
    Chunk.__table__.drop(engine, checkfirst=True)
    init_db()
    splitter = RecursiveCharacterTextSplitter(chunk_size=1000, chunk_overlap=100)
    pieces = guide_pieces(splitter) + note_pieces(splitter)
    vectors: list[list[float]] = []
    for start in range(0, len(pieces), BATCH):
        vectors.extend(embed([piece["content"] for piece in pieces[start:start + BATCH]]))
    db = SessionLocal()
    try:
        db.add_all(
            Chunk(
                source=piece["source"],
                role=piece["role"],
                kind=piece["kind"],
                page=piece["page"],
                title=piece["title"],
                source_date=piece["date"],
                content=piece["content"],
                embedding=vector,
            )
            for piece, vector in zip(pieces, vectors)
        )
        db.commit()
    finally:
        db.close()
    guides = sum(1 for piece in pieces if piece["kind"] == "guide")
    print(f"Indexed {guides} guide chunks and {len(pieces) - guides} note chunks from {settings.docs_dir}")


if __name__ == "__main__":
    main()
