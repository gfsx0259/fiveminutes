import json
from datetime import datetime, timedelta, timezone

from langchain_core.tools import tool

from app import rider
from app.ai.catalog import read_tool
from app.ai.knowledge import later_source_wins, search
from app.db.session import SessionLocal


PAGES = {
    "period_stats": {"label": "Dashboard", "to": "/"},
    "breakdown_partner": {"label": "Reports", "to": "/reports"},
    "breakdown_buyer": {"label": "Performance", "to": "/performance"},
    "breakdown_admin": {"label": "Reports", "to": "/reports"},
    "send_example": {"label": "Integration", "to": "/integration"},
    "demands": {"label": "Demands", "to": "/demands"},
    "balance": {"label": "Balance", "to": "/balance"},
}


def seat() -> dict:
    user = rider.session_payload.get().get("user") or {}
    return {
        "role": user.get("role") or "",
        "permissions": user.get("permissions") or [],
        "id": user.get("id") or "",
    }


def money_allowed() -> bool:
    who = seat()
    if who["role"] == "admin":
        return True
    return "wallet.view" in who["permissions"]


def _window_label(from_day: str, to_day: str) -> str:
    if from_day == to_day:
        return f"{from_day} UTC"
    return f"{from_day} to {to_day} UTC"


def _cents(value: int) -> str:
    return f"{value / 100:.2f}"


def _dollars(cents: int) -> str:
    amount = cents / 100
    if cents % 100 == 0:
        return f"${amount:,.0f}"
    return f"${amount:,.2f}"


@tool
def account_balance() -> str:
    """Current balance of this seat, the same figure as the cabinet header. No other account."""
    who = seat()
    session = rider.session_payload.get()
    user = session.get("user") or {}
    budget = session.get("budget") or {}
    if who["role"] != "admin" and not money_allowed():
        return json.dumps({
            "hidden": True,
            "note": "This seat cannot see the wallet, same as the Balance page.",
            "page": PAGES["balance"],
        })
    if who["role"] != "admin" and budget.get("leftCents") is not None:
        left = int(budget["leftCents"])
        return json.dumps({
            "kind": "budget",
            "team": budget.get("teamName") or "",
            "cents": left,
            "amount": _dollars(left),
            "page": PAGES["balance"],
        })
    if who["role"] == "admin":
        organization = user.get("organization") or {}
        cents = organization.get("balanceCents")
        if not isinstance(cents, int):
            return json.dumps({"hidden": True, "note": "The organization balance is not in this session."})
        return json.dumps({
            "kind": "organization",
            "cents": cents,
            "amount": _dollars(cents),
            "page": {"label": "Dashboard", "to": "/"},
        })
    cents = user.get("balanceCents")
    if not isinstance(cents, int):
        return json.dumps({
            "hidden": True,
            "note": "This seat cannot see the wallet, same as the Balance page.",
            "page": PAGES["balance"],
        })
    return json.dumps({
        "kind": "balance",
        "cents": cents,
        "amount": _dollars(cents),
        "page": PAGES["balance"],
    })


@tool
def wallet_movements(deposits_only: bool = False, day: str = "") -> str:
    """This seat's wallet movements, the same list as Transactions. Dates and amounts only. day filters incoming payouts to YYYY-MM-DD."""
    if seat()["role"] != "admin" and not money_allowed():
        return json.dumps({
            "hidden": True,
            "note": "This seat cannot see the wallet, same as the Balance page.",
            "page": PAGES["balance"],
        })
    try:
        payload = rider.get("/wallet/transactions")
    except rider.RiderError as error:
        return json.dumps({"error": error.message, "page": {"label": "Transactions", "to": "/transactions"}})
    page = {"label": "Transactions", "to": "/transactions"}
    if day:
        rows = []
        total = 0
        for row in payload.get("transactions") or []:
            if not str(row.get("createdAt") or "").startswith(day):
                continue
            if row.get("kind") != "buyer_lead_credit":
                continue
            cents = int(row.get("amountCents") or 0)
            total += cents
            rows.append({"amount": _dollars(cents), "at": day})
        return json.dumps({
            "day": day,
            "received": _dollars(total),
            "receivedCents": total,
            "count": len(rows),
            "rows": rows,
            "page": page,
        })
    topups = []
    payouts = []
    for row in payload.get("transactions") or []:
        kind = row.get("kind") or ""
        item = {
            "kind": kind,
            "amount": _dollars(int(row.get("amountCents") or 0)),
            "at": str(row.get("createdAt") or "")[:10],
        }
        if kind in {"deposit", "adjustment"} and row.get("direction") == "credit":
            topups.append(item)
        elif kind == "buyer_lead_credit" and len(payouts) < 3:
            payouts.append(item)
    body = {
        "topups": topups[:6],
        "recentPayouts": payouts,
        "page": page,
    }
    if deposits_only and not topups:
        body["note"] = "No deposit entries. Incoming money on this account is lead payouts."
    return json.dumps(body)


@tool
def list_postbacks() -> str:
    """This seat's postbacks and whether the last delivery worked. Same list as Integration."""
    try:
        payload = rider.get("/postbacks")
    except rider.RiderError as error:
        return json.dumps({"error": error.message, "page": {"label": "Integration", "to": "/integration"}})
    rows = []
    for item in payload.get("postbacks") or []:
        last = item.get("last") or {}
        active = bool(item.get("active"))
        last_status = last.get("status") or ""
        if not active:
            state = "paused"
        elif last_status == "failed":
            state = "failing"
        elif last_status == "sent":
            state = "working"
        elif last_status == "":
            state = "no deliveries yet"
        else:
            state = last_status
        rows.append({
            "name": item.get("name") or "",
            "event": item.get("event") or "",
            "method": item.get("method") or "",
            "url": str(item.get("url") or "").split("?", 1)[0],
            "active": active,
            "state": state,
            "sent": item.get("sent") or 0,
            "failed": item.get("failed") or 0,
            "lastCode": last.get("responseCode"),
            "lastError": str(last.get("error") or "")[:160],
        })
    return json.dumps({"postbacks": rows, "page": {"label": "Integration", "to": "/integration"}})


@tool
def list_offers() -> str:
    """This buyer's current offers: vertical, country, source, status. Same list as Demands."""
    try:
        payload = rider.get("/offers")
    except rider.RiderError as error:
        return json.dumps({"error": error.message, "page": {"label": "Demands", "to": "/demands"}})
    rows = []
    for offer in payload.get("offers") or []:
        if offer.get("status") in {"rejected", "cancelled"}:
            continue
        rows.append({
            "vertical": offer.get("vertical") or "",
            "country": offer.get("geo") or "",
            "source": offer.get("trafficSource") or "",
            "status": offer.get("status") or "",
            "volume": offer.get("volume"),
            "supplied": offer.get("supplied"),
        })
    return json.dumps({
        "offers": rows,
        "note": "Current offers, including ones opened before today.",
        "page": {"label": "Demands", "to": "/demands"},
    })


def _on_day(value: object, day: str) -> bool:
    return str(value or "").startswith(day)


def _buyer_net(lead: dict, markup: int) -> int:
    if lead.get("buyerNetCents") is not None:
        return int(lead["buyerNetCents"])
    price = int(lead.get("priceCents") or 0)
    return price - (price * markup + 50) // 100


def _outcome(lead: dict) -> str:
    if lead.get("status") != "sold":
        return "unsold"
    if lead.get("clientRejected"):
        return "rejected"
    if lead.get("clientDeposit"):
        return "approved"
    return "paid" if lead.get("paid") else "waiting"


@tool
def today_board(day: str) -> str:
    """The same figures as the buyer dashboard for one UTC day: leads, partner decisions, payouts, open demands, top countries."""
    try:
        leads = rider.get("/leads").get("leads") or []
    except rider.RiderError as error:
        return json.dumps({"error": error.message, "page": {"label": "Dashboard", "to": "/dashboard"}})
    transactions: list = []
    caps: list = []
    offers: list = []
    presets: list = []
    try:
        transactions = rider.get("/wallet/transactions").get("transactions") or []
    except rider.RiderError:
        transactions = []
    for path, bucket in (("/caps", caps), ("/offers", offers), ("/presets", presets)):
        try:
            bucket.extend(rider.get(path).get(path[1:]) or [])
        except rider.RiderError:
            continue
    markup = int(((rider.session_payload.get().get("user") or {}).get("organization") or {}).get("markupPercent") or 10)
    sent = [lead for lead in leads if not lead.get("isTest") and _on_day(lead.get("createdAt"), day)]
    sold = approved = rejected = waiting = waiting_cents = 0
    countries: dict[str, dict] = {}
    for lead in sent:
        outcome = _outcome(lead)
        net = _buyer_net(lead, markup)
        if outcome != "unsold":
            sold += 1
        if outcome == "approved":
            approved += 1
        elif outcome == "rejected":
            rejected += 1
        elif outcome == "waiting":
            waiting += 1
            waiting_cents += net
        country = str(lead.get("country") or "Unknown")
        bucket = countries.setdefault(country, {"country": country, "leads": 0, "paidCents": 0})
        bucket["leads"] += 1
        if outcome in {"paid", "approved"}:
            bucket["paidCents"] += net
    paid_cents = sum(
        int(row.get("amountCents") or 0)
        for row in transactions
        if row.get("kind") == "buyer_lead_credit" and row.get("direction") == "credit" and _on_day(row.get("createdAt"), day)
    )
    preset_by_id = {item.get("id"): item for item in presets}
    open_demands = []
    for cap in caps:
        if cap.get("stock"):
            continue
        service_on = cap.get("serviceOn")
        if service_on and str(service_on)[:10] < day:
            continue
        held = 0
        for offer in offers:
            if offer.get("presetId") != cap.get("presetId") or offer.get("serviceOn") != service_on:
                continue
            if offer.get("status") not in {"pending", "approved"}:
                continue
            held += max(0, int(offer.get("volume") or 0) - int(offer.get("supplied") or 0))
        left = max(0, int(cap.get("volume") or 0) - int(cap.get("supplied") or 0) - held)
        if left <= 0:
            continue
        preset = preset_by_id.get(cap.get("presetId")) or {}
        open_demands.append({
            "vertical": preset.get("vertical") or "",
            "country": cap.get("geo") or "",
            "source": cap.get("trafficSource") or "",
            "left": left,
            "price": _dollars(int(preset.get("basePriceCents") or 0)),
        })
    open_demands.sort(key=lambda item: item["left"], reverse=True)
    top_countries = sorted(countries.values(), key=lambda item: item["paidCents"], reverse=True)[:5]
    decided = approved + rejected + waiting
    return json.dumps({
        "day": day,
        "leads": len(sent),
        "sold": sold,
        "approved": approved,
        "rejected": rejected,
        "waiting": waiting,
        "awaiting": _dollars(waiting_cents),
        "approvalRate": round(100 * approved / decided, 1) if decided else 0,
        "paid": _dollars(paid_cents),
        "openDemands": open_demands[:5],
        "countries": [{"country": item["country"], "leads": item["leads"], "paid": _dollars(item["paidCents"])} for item in top_countries],
        "page": {"label": "Dashboard", "to": "/dashboard"},
    })


@tool
def search_base(question: str) -> str:
    """Look up how Rider works. Pass the user's question. Returns notes for this seat's role only."""
    who = seat()
    db = SessionLocal()
    try:
        chunks = later_source_wins(search(db, question, who["role"]))
    finally:
        db.close()
    pages = {
        "day-15-12-2026-company-pricing.md": {"label": "Settings", "to": "/settings"},
        "day-15-12-2026-buyer-intake.md": PAGES["send_example"],
    }
    if not chunks:
        return json.dumps({"found": False, "chunks": []})
    first = chunks[0]
    page = {"label": first["title"], "to": first["page"]} if first.get("page") else pages.get(first["source"])
    return json.dumps({
        "found": True,
        "chunks": chunks,
        "page": page,
    })


@tool
def send_example() -> str:
    """Buyer only. Build a POST /v1/lead sample from one of this buyer's own offers. Never returns an API key."""
    who = seat()
    if who["role"] != "buyer":
        return json.dumps({"error": "Only a buyer gets a send sample."})
    try:
        payload = rider.get("/offers")
    except rider.RiderError as error:
        return json.dumps({"error": error.message})
    offers = [row for row in payload.get("offers") or [] if row.get("status") == "approved"]
    if not offers:
        offers = [row for row in payload.get("offers") or [] if row.get("status") not in {"rejected", "cancelled"}]
    sample = {
        "phone": "+10000000000",
        "email": "lead@example.com",
        "first_name": "Alex",
        "last_name": "Example",
        "ip": "203.0.113.10",
        "is_test": True,
    }
    page = PAGES["send_example"]
    if not offers:
        return json.dumps({
            "sample": sample,
            "note": "This buyer has no offer. The sample has no matching fields. Open Demands to see what can be sent.",
            "page": PAGES["demands"],
            "test": "A test lead is stored in My leads. It is not sold, not stocked and not counted.",
        })
    offer = offers[0]
    sample["vertical"] = offer.get("vertical") or ""
    sample["country_code"] = offer.get("geo") or ""
    sample["traffic_source"] = offer.get("trafficSource") or ""
    if offer.get("age") and offer.get("age") != "all":
        sample["age"] = offer["age"]
    if offer.get("gender") and offer.get("gender") != "all":
        sample["gender"] = offer["gender"]
    return json.dumps({
        "sample": sample,
        "offer": {
            "vertical": sample.get("vertical"),
            "country_code": sample.get("country_code"),
            "traffic_source": sample.get("traffic_source"),
        },
        "note": "Values come from this buyer's own offer. The API key stays on the Integration page.",
        "page": page,
        "test": "is_test true stores the lead in My leads. It is not sold, not stocked and not counted.",
    })


def _sum_days(rows: list[dict]) -> dict:
    totals = {key: 0 for key in ("leads", "sold", "cpl", "cpa", "approved", "rejected", "waiting", "moneyCents", "feeCents")}
    for row in rows:
        for key in totals:
            totals[key] += int(row.get(key) or 0)
    return totals


def _present_admin(totals: dict, window: str) -> dict:
    body = {
        "window": window,
        "leads": totals["leads"],
        "sold": totals["sold"],
        "approved": totals["approved"],
        "rejected": totals["rejected"],
        "waiting": totals["waiting"],
        "page": PAGES["period_stats"],
    }
    if money_allowed():
        body["spend"] = _cents(totals["moneyCents"])
        body["fee"] = _cents(totals["feeCents"])
    return body


def _leads_in_window(from_ms: int, to_ms: int) -> tuple[list[dict], int, bool]:
    payload = rider.get("/leads", {"from": from_ms, "to": to_ms, "perPage": 2000, "page": 1})
    leads = payload.get("leads") or []
    total = int(payload.get("total") or len(leads))
    return leads, total, total > len(leads)


def _tally_leads(leads: list[dict], role: str) -> dict:
    totals = {"leads": 0, "sold": 0, "approved": 0, "rejected": 0, "waiting": 0, "moneyCents": 0}
    for lead in leads:
        if lead.get("isTest"):
            continue
        totals["leads"] += 1
        sold = bool(lead.get("soldAt"))
        if sold:
            totals["sold"] += 1
        if lead.get("clientDeposit"):
            totals["approved"] += 1
        elif lead.get("clientRejected"):
            totals["rejected"] += 1
        elif sold:
            totals["waiting"] += 1
        if role == "partner":
            totals["moneyCents"] += int(lead.get("partnerPriceCents") or 0)
        elif role == "buyer":
            totals["moneyCents"] += int(lead.get("buyerNetCents") or 0)
    return totals


@tool
def period_stats(from_day: str, to_day: str) -> str:
    """Totals for a date window. from_day and to_day are YYYY-MM-DD in UTC. Today is the organization's current UTC day. Test leads are excluded."""
    who = seat()
    window = _window_label(from_day, to_day)
    try:
        start, end = _bounds(from_day, to_day)
    except ValueError as error:
        return json.dumps({"error": str(error)})
    if who["role"] == "admin":
        try:
            days = rider.get("/admin/days", {"days": 120, "tz": "UTC"}).get("days") or []
            companies = rider.get("/admin/companies").get("companies") or []
        except rider.RiderError as error:
            return json.dumps({"error": error.message})
        roles = {row.get("id"): row.get("role") for row in companies}
        start_ms = int(start.timestamp() * 1000)
        end_ms = int(end.timestamp() * 1000)
        chosen = [row for row in days if start_ms <= int(row.get("day") or 0) < end_ms]
        partners = _sum_days([row for row in chosen if roles.get(row.get("accountId")) == "partner"])
        buyers = _sum_days([row for row in chosen if roles.get(row.get("accountId")) == "buyer"])
        return json.dumps({
            "window": window,
            "partners": _present_admin(partners, window),
            "buyers": {
                "leads": buyers["leads"],
                "sold": buyers["sold"],
                "approved": buyers["approved"],
                "rejected": buyers["rejected"],
                "waiting": buyers["waiting"],
                "payout": _cents(buyers["moneyCents"]) if money_allowed() else None,
            },
            "page": PAGES["period_stats"],
            "source": "Same day rows as the admin dashboard.",
        })
    try:
        leads, total, truncated = _leads_in_window(int(start.timestamp() * 1000), int(end.timestamp() * 1000))
    except rider.RiderError as error:
        return json.dumps({"error": error.message})
    totals = _tally_leads(leads, who["role"])
    body = {
        "window": window,
        "leads": totals["leads"],
        "sold": totals["sold"],
        "approved": totals["approved"],
        "rejected": totals["rejected"],
        "waiting": totals["waiting"],
        "page": PAGES["period_stats"],
        "truncated": truncated,
        "matched": total,
    }
    if money_allowed():
        if who["role"] == "partner":
            body["paid"] = _cents(totals["moneyCents"])
        elif who["role"] == "buyer":
            body["payout"] = _cents(totals["moneyCents"])
    else:
        body["money"] = "This seat cannot see wallet figures."
    return json.dumps(body)


@tool
def breakdown(from_day: str, to_day: str, group: str) -> str:
    """Same totals split by country, vertical, source or model. Group company is admin only."""
    who = seat()
    allowed = {"country", "vertical", "source", "model", "company"}
    if group not in allowed:
        return json.dumps({"error": "Group must be country, vertical, source, model or company."})
    if group == "company" and who["role"] != "admin":
        return json.dumps({"error": "Company breakdown is for an admin."})
    if group == "model" and who["role"] != "admin":
        return json.dumps({"error": "Model breakdown is on the admin report."})
    window = _window_label(from_day, to_day)
    page_key = f"breakdown_{who['role']}" if who["role"] in {"partner", "buyer", "admin"} else "breakdown_admin"
    if who["role"] == "admin":
        try:
            rows = rider.get("/admin/report", {
                "from": from_day,
                "to": (datetime.strptime(to_day, "%Y-%m-%d") + timedelta(days=1)).strftime("%Y-%m-%d"),
                "group": group,
                "role": "partner",
                "tz": "UTC",
            }).get("rows") or []
        except rider.RiderError as error:
            return json.dumps({"error": error.message})
        cleaned = []
        for row in rows:
            item = {
                "label": row.get("label") or row.get("key"),
                "leads": row.get("leads"),
                "sold": row.get("sold"),
                "approved": row.get("approved"),
                "rejected": row.get("rejected"),
                "waiting": row.get("waiting"),
            }
            if money_allowed():
                item["spend"] = _cents(int(row.get("spendCents") or 0))
                item["fee"] = _cents(int(row.get("feeCents") or 0))
            cleaned.append(item)
        return json.dumps({"window": window, "group": group, "rows": cleaned[:30], "page": PAGES[page_key]})
    try:
        start, end = _bounds(from_day, to_day)
        leads, total, truncated = _leads_in_window(int(start.timestamp() * 1000), int(end.timestamp() * 1000))
    except (rider.RiderError, ValueError) as error:
        message = error.message if isinstance(error, rider.RiderError) else str(error)
        return json.dumps({"error": message})
    field = {"country": "country", "vertical": "vertical", "source": "trafficSource", "model": "vertical"}[group]
    buckets: dict[str, dict] = {}
    for lead in leads:
        if lead.get("isTest"):
            continue
        key = str(lead.get(field) or "Unknown")
        bucket = buckets.setdefault(key, {"label": key, "leads": 0, "sold": 0, "paidCents": 0})
        bucket["leads"] += 1
        if lead.get("soldAt"):
            bucket["sold"] += 1
            if who["role"] == "partner":
                bucket["paidCents"] += int(lead.get("partnerPriceCents") or 0)
            elif who["role"] == "buyer":
                bucket["paidCents"] += int(lead.get("buyerNetCents") or 0)
    rows = []
    for bucket in sorted(buckets.values(), key=lambda item: item["leads"], reverse=True)[:30]:
        item = {"label": bucket["label"], "leads": bucket["leads"], "sold": bucket["sold"]}
        if money_allowed():
            item["paid" if who["role"] == "partner" else "payout"] = _cents(bucket["paidCents"])
        rows.append(item)
    return json.dumps({
        "window": window,
        "group": group,
        "rows": rows,
        "truncated": truncated,
        "matched": total,
        "page": PAGES[page_key],
    })


def _bounds(from_day: str, to_day: str) -> tuple[datetime, datetime]:
    start = datetime.strptime(from_day, "%Y-%m-%d").replace(tzinfo=timezone.utc)
    end = datetime.strptime(to_day, "%Y-%m-%d").replace(tzinfo=timezone.utc)
    end = end.replace(hour=23, minute=59, second=59)
    if end < start:
        raise ValueError("The end of the period must be after its start")
    return start, end.replace(microsecond=999000)


def tools_for(role: str) -> list:
    catalog = [search_base, period_stats, breakdown, account_balance, wallet_movements, list_postbacks, list_offers, today_board, read_tool(role)]
    if role == "buyer":
        catalog.append(send_example)
    return catalog
