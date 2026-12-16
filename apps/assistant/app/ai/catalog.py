import json
import re
from collections import Counter
from dataclasses import dataclass, field
from datetime import datetime, timedelta, timezone
from typing import Literal

from langchain_core.tools import StructuredTool
from pydantic import BaseModel, Field, create_model

from app import rider


SENSITIVE = re.compile(
    r"(secret|token|password|passwd|api_?key|cookie|authorization|signature|headers|^values$|body$|payload$|^raw)",
    re.IGNORECASE,
)
ROWS = 20
STEPS = (20, 10, 5, 3)
TEXT = 300
LIMIT = 6000


@dataclass(frozen=True)
class Endpoint:
    path: str
    roles: frozenset[str]
    about: str
    page: dict
    params: dict[str, str] = field(default_factory=dict)


ALL = frozenset({"admin", "partner", "buyer"})
PARTNER = frozenset({"partner"})
BUYER = frozenset({"buyer"})
ADMIN = frozenset({"admin"})


ENDPOINTS: dict[str, Endpoint] = {
    "profile": Endpoint("/profile", ALL, "Your name, time zone and which mail topics you get.", {"label": "Account", "to": "/account"}),
    "notifications": Endpoint("/notifications", ALL, "Notifications in the bell and how many are unread.", {"label": "Notifications", "to": "/"}),
    "presets": Endpoint("/presets", ALL, "Lead presets: vertical, country, traffic source, model and catalog price.", {"label": "Presets", "to": "/presets"}),
    "leads": Endpoint(
        "/leads",
        ALL,
        "Lead journal, newest first, with the total count. Filters narrow it down.",
        {"label": "Leads", "to": "/leads"},
        {
            "from_day": "first day YYYY-MM-DD, UTC",
            "to_day": "last day YYYY-MM-DD, UTC",
            "statuses": "comma list: sold, in_stock, rejected, delivered",
            "countries": "comma list of ISO codes",
            "verticals": "comma list",
            "lead": "lead id or part of it",
            "order": "order id",
            "deposit": "yes or no",
        },
    ),
    "lead": Endpoint("/leads/{uuid}", ALL, "One lead by its id: status, price, partner decision.", {"label": "Leads", "to": "/leads"}, {"uuid": "lead id"}),
    "transactions": Endpoint("/wallet/transactions", PARTNER | BUYER, "Wallet movements of this account, newest first.", {"label": "Transactions", "to": "/transactions"}),
    "funds": Endpoint("/wallet/funds", PARTNER | BUYER, "Balance, reserved money, pending top-ups and withdrawals, payment methods.", {"label": "Balance", "to": "/balance"}),
    "team": Endpoint("/team", PARTNER | BUYER, "Teams, people, their permissions and team budgets.", {"label": "Team", "to": "/team"}),
    "team_events": Endpoint("/team/events", PARTNER | BUYER, "What changed in the team: invites, rights, budgets.", {"label": "Team", "to": "/team"}),
    "postbacks": Endpoint("/postbacks", ALL, "Postbacks, their events and the last deliveries.", {"label": "Integration", "to": "/integration"}),
    "orders": Endpoint("/orders", PARTNER | ADMIN, "Orders with volume, supplied count, price, status and hours.", {"label": "Orders", "to": "/orders"}),
    "stock": Endpoint("/warehouse", PARTNER | ADMIN, "Leads in stock per preset: available now, age zones, today's caps.", {"label": "Buy leads", "to": "/stock"}),
    "shelf_age_policy": Endpoint("/organization/shelf-age-policy", PARTNER | ADMIN, "How old a stock lead may be and the price of each age zone.", {"label": "Buy leads", "to": "/stock"}),
    "crm_connections": Endpoint("/crm-connections", PARTNER, "CRM connections and the latest CRM deliveries.", {"label": "Integration", "to": "/integration"}),
    "offers": Endpoint("/offers", BUYER | ADMIN, "Affiliate offers (caps): vertical, country, source, volume, supplied, status.", {"label": "Demands", "to": "/demands"}),
    "demands": Endpoint("/caps", BUYER | ADMIN, "What partners buy right now: open order volume per preset and day.", {"label": "Demands", "to": "/demands"}),
    "integration": Endpoint("/integration", BUYER, "Whether the API integration is completed.", {"label": "Integration", "to": "/integration"}),
    "companies": Endpoint("/admin/companies", ADMIN, "Partner and affiliate companies with stage, status, balance, manager and caps.", {"label": "Companies", "to": "/companies"}),
    "tasks": Endpoint("/admin/tasks", ADMIN, "Manager tasks: what waits, who owns it, how long.", {"label": "Tasks", "to": "/tasks"}),
    "approvals": Endpoint("/approvals/caps", ADMIN, "Cap requests waiting for a decision with their risk.", {"label": "Approvals", "to": "/approvals"}),
    "balance_requests": Endpoint("/funds", ADMIN, "Top-up and withdrawal requests of all accounts and their balances.", {"label": "Balances", "to": "/balances"}),
    "ledger": Endpoint("/admin/ledger", ADMIN, "Money movements of the organization.", {"label": "Transactions", "to": "/ledger"}, {"days": "how many days back", "tz": "time zone, default UTC"}),
    "days": Endpoint("/admin/days", ADMIN, "Leads and money per account per day.", {"label": "Dashboard", "to": "/dashboard"}, {"days": "how many days back", "tz": "time zone, default UTC"}),
    "report": Endpoint(
        "/admin/report",
        ADMIN,
        "Report grouped by country, vertical, source, model or company.",
        {"label": "Performance", "to": "/performance"},
        {"from": "first day YYYY-MM-DD", "to": "last day YYYY-MM-DD", "group": "country, vertical, source, model or company", "role": "partner or buyer"},
    ),
    "activity": Endpoint("/admin/activity", ADMIN, "Who did what: managers, teams, money and system events.", {"label": "Activity", "to": "/activity"}, {"days": "how many days back"}),
    "deliveries": Endpoint("/admin/deliveries", ADMIN, "Deliveries of leads to partners' CRMs and their errors.", {"label": "Deliveries", "to": "/deliveries"}, {"days": "how many days back"}),
    "stock_lots": Endpoint("/admin/stock", ADMIN, "Stock lots per affiliate, leads leaving soon.", {"label": "Stock", "to": "/warehouse"}),
    "failed_messages": Endpoint("/admin/failed-messages", ADMIN, "Messages set aside after errors and how many wait.", {"label": "Balances", "to": "/balances"}),
    "users": Endpoint("/users", ADMIN, "Users of the organization and their roles.", {"label": "Users", "to": "/users"}),
    "rotation": Endpoint("/organization/rotation", ADMIN, "Rotation axes and folders of the orders tree.", {"label": "Orders", "to": "/orders"}),
    "adapters": Endpoint("/crm-adapters", ADMIN, "CRM adapters and their fields.", {"label": "Adapters", "to": "/adapters"}),
}


def _ms(day: str, end: bool) -> int:
    moment = datetime.strptime(day, "%Y-%m-%d").replace(tzinfo=timezone.utc)
    if end:
        moment = moment.replace(hour=23, minute=59, second=59, microsecond=999000)
    return int(moment.timestamp() * 1000)


def _query(name: str, params: dict[str, str]) -> tuple[str, dict]:
    endpoint = ENDPOINTS[name]
    allowed = {key: str(value).strip() for key, value in params.items() if key in endpoint.params and str(value).strip()}
    path = endpoint.path
    if "{uuid}" in path:
        uuid = allowed.pop("uuid", "")
        if not re.fullmatch(r"[0-9a-f-]{36}", uuid):
            raise ValueError("Pass the lead id as uuid.")
        path = path.replace("{uuid}", uuid)
    query: dict = {}
    if name == "leads":
        query = {"page": 1, "perPage": ROWS}
        if "from_day" in allowed:
            query["from"] = _ms(allowed.pop("from_day"), False)
        if "to_day" in allowed:
            query["to"] = _ms(allowed.pop("to_day"), True)
    elif name in {"ledger", "days"}:
        query = {"days": 30, "tz": "UTC"}
    elif name in {"activity", "deliveries"}:
        query = {"days": 7}
    elif name == "report":
        today = datetime.now(timezone.utc).date().isoformat()
        query = {"from": today, "to": today, "group": "country", "role": "partner", "tz": "UTC"}
    query.update(allowed)
    if name == "report":
        query["to"] = _next_day(query["to"])
    return path, query


def _next_day(day: str) -> str:
    return (datetime.strptime(day, "%Y-%m-%d") + timedelta(days=1)).strftime("%Y-%m-%d")


def _matches(item: dict, where: dict[str, str]) -> bool:
    for key, wanted in where.items():
        value = item.get(key)
        if value is None or str(value).lower() != str(wanted).lower():
            return False
    return True


def _clean(value, where: dict[str, str], cut: dict[str, int], rows: int, path: str = ""):
    if isinstance(value, dict):
        return {key: _clean(item, where, cut, rows, f"{path}.{key}") for key, item in value.items() if not SENSITIVE.search(key)}
    if isinstance(value, list):
        kept = [row for row in value if not (where and isinstance(row, dict)) or _matches(row, where)]
        if len(kept) > rows:
            cut[path or "list"] = len(kept)
        return [_clean(row, {}, cut, rows, f"{path}[]") for row in kept[:rows]]
    if isinstance(value, str) and len(value) > TEXT:
        return value[:TEXT] + "…"
    return value


def _summary(value, where: dict[str, str]) -> str:
    if not isinstance(value, dict):
        return ""
    if isinstance(value.get("total"), int):
        rows = next((rows for rows in value.values() if isinstance(rows, list)), [])
        return f"{value['total']} match the filters; the first {min(len(rows), ROWS)} are below."
    parts = []
    for key, rows in value.items():
        if not (isinstance(rows, list) and rows and isinstance(rows[0], dict)):
            continue
        line = f"{key}: {len(rows)} in total"
        statuses = Counter(str(row.get("status")) for row in rows if row.get("status") is not None)
        if statuses:
            line += " (" + ", ".join(f"{status} {count}" for status, count in statuses.most_common()) + ")"
        if where and any(all(field in row for field in where) for row in rows):
            matching = sum(1 for row in rows if _matches(row, where))
            line += f"; matching {', '.join(f'{field}={wanted}' for field, wanted in where.items())}: {matching}"
        parts.append(line)
    return "; ".join(parts)


def read(name: str, params: dict[str, str] | None = None, where: dict[str, str] | None = None) -> dict:
    role = (rider.session_payload.get().get("user") or {}).get("role") or ""
    endpoint = ENDPOINTS.get(name)
    if endpoint is None or role not in endpoint.roles:
        return {"error": f"{name} is not available in this cabinet."}
    try:
        path, query = _query(name, params or {})
        payload = rider.get(path, query)
    except ValueError as error:
        return {"error": str(error)}
    except rider.RiderError as error:
        return {"error": error.message, "page": endpoint.page}
    summary = _summary(payload, where or {})
    for rows in STEPS:
        cut: dict[str, int] = {}
        body = {"summary": summary, "data": _clean(payload, where or {}, cut, rows), "page": endpoint.page}
        if cut:
            body["shownRows"] = rows
        if len(json.dumps(body, ensure_ascii=False, default=str)) <= LIMIT:
            return body
    return {"summary": summary, "note": "Too much to show at once. Narrow it with where or params.", "page": endpoint.page}


def read_tool(role: str) -> StructuredTool:
    names = [name for name, endpoint in ENDPOINTS.items() if role in endpoint.roles]
    lines = []
    for name in names:
        endpoint = ENDPOINTS[name]
        hint = f" Params: {', '.join(f'{key} ({about})' for key, about in endpoint.params.items())}." if endpoint.params else ""
        lines.append(f"- {name}: {endpoint.about}{hint}")
    Arguments = create_model(
        "CabinetRead",
        name=(Literal[tuple(names)], Field(description="Which list or page to read.")),
        params=(dict[str, str], Field(default_factory=dict, description="Optional query parameters listed for that name.")),
        where=(dict[str, str], Field(default_factory=dict, description="Optional exact filters on list rows, for example {\"status\": \"paused\"}.")),
        __base__=BaseModel,
    )

    def run(name: str, params: dict[str, str] | None = None, where: dict[str, str] | None = None) -> str:
        return json.dumps(read(name, params, where), ensure_ascii=False, default=str)

    return StructuredTool.from_function(
        func=run,
        name="cabinet_read",
        description=(
            "Read any list or page of this cabinet with the user's own rights, the same data the page shows. "
            "Read only. The summary line has the exact counts; data has only the first rows.\n" + "\n".join(lines)
        ),
        args_schema=Arguments,
    )
