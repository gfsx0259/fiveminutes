import json
import re
from datetime import datetime, timezone

import uuid

from fastapi import APIRouter, BackgroundTasks, HTTPException, Request
from openai import APIConnectionError
from langchain_core.messages import HumanMessage, SystemMessage, ToolMessage
from pydantic import BaseModel, Field

from app import rider
from app.centrifugo import channel_for, connection_token, publish
from app.ai.agent import build_agent
from app.ai.catalog import ENDPOINTS, read
from app.ai.llm import get_llm
from app.ai.tools import account_balance, breakdown, list_offers, list_postbacks, period_stats, search_base, send_example, today_board, wallet_movements


router = APIRouter()

_NUMBER = re.compile(r"\d+(?:\.\d+)?")


class Turn(BaseModel):
    role: str = Field(pattern="^(user|assistant)$")
    text: str = Field(max_length=1500)


class Ask(BaseModel):
    question: str = Field(min_length=1, max_length=2000)
    page: str = ""
    id: str = ""
    history: list[Turn] = Field(default_factory=list, max_length=8)


class Accepted(BaseModel):
    id: str


class Answer(BaseModel):
    answer: str
    links: list[dict]


def _tool_payloads(messages) -> dict[str, dict]:
    payloads: dict[str, dict] = {}
    for message in messages:
        if not isinstance(message, ToolMessage):
            continue
        try:
            data = json.loads(message.content)
        except (TypeError, json.JSONDecodeError):
            data = {"text": str(message.content)}
        if isinstance(data, dict):
            payloads[message.name or "tool"] = data
    return payloads


def _links(payloads: dict[str, dict]) -> list[dict]:
    found: list[dict] = []
    seen: set[str] = set()
    for payload in payloads.values():
        page = payload.get("page")
        if isinstance(page, dict) and page.get("to") and page["to"] not in seen:
            seen.add(page["to"])
            found.append({"label": page.get("label") or "Open", "to": page["to"]})
    return found


def _numbers(text: str) -> set[str]:
    return set(_NUMBER.findall(text))


def _tool_dump(text: str) -> bool:
    stripped = text.strip()
    return stripped.startswith("(") or stripped.startswith("{") or "period_stats" in stripped or "search_base" in stripped


def _cyrillic_share(text: str) -> float:
    letters = [char for char in text.lower() if char.isalpha()]
    if not letters:
        return 0
    cyrillic = sum(1 for char in letters if "а" <= char <= "я" or char == "ё")
    return cyrillic / len(letters)


def _russian(text: str) -> bool:
    return _cyrillic_share(text) >= 0.4


def _wrong_language(question: str, answer: str) -> bool:
    cjk = any("\u4e00" <= char <= "\u9fff" for char in answer)
    if cjk:
        return True
    if _russian(question):
        return not _russian(answer)
    return _russian(answer)


def _fragment(question: str) -> bool:
    """A follow-up that names no subject of its own, so the previous turns still apply."""
    text = question.lower()
    nouns = ("постбек", "постбэк", "postback", "оффер", "офер", "offer", "деманд", "выруч", "заработ", "лид", "lead", "баланс", "пополн", "транзак", "интегра", *(word for words, _ in SECTIONS for word in words))
    return not any(word in text for word in nouns)


SECTIONS = (
    (("истори команд", "кто пригласил", "team history"), {"partner": "team_events", "buyer": "team_events"}),
    (("заказ", "order"), {"partner": "orders", "admin": "orders"}),
    (("склад", "сток", "stock", "в наличии"), {"partner": "stock", "admin": "stock_lots"}),
    (("пресет", "preset"), {"partner": "presets", "buyer": "presets", "admin": "presets"}),
    (("команд", "участник", "сотрудник", "team", "member"), {"partner": "team", "buyer": "team"}),
    (("уведомлен", "колокол", "notification"), {"partner": "notifications", "buyer": "notifications", "admin": "notifications"}),
    (("заявк", "вывод", "пополн", "withdraw", "request", "deposit", "top-up"), {"partner": "funds", "buyer": "funds", "admin": "balance_requests"}),
    (("crm", "срм", "подключени", "доставк", "deliver"), {"partner": "crm_connections", "admin": "deliveries"}),
    (("компани", "партнёр", "партнер", "аффилейт", "compan"), {"admin": "companies"}),
    (("задач", "task"), {"admin": "tasks"}),
    (("одобрени", "approval"), {"admin": "approvals"}),
    (("журнал действий", "активност", "кто изменил", "activity"), {"admin": "activity"}),
    (("менеджер", "пользовател", "manager", "user"), {"admin": "users"}),
    (("адаптер", "adapter"), {"admin": "adapters"}),
    (("спрос", "что покупают"), {"buyer": "demands"}),
    (("профил", "часовой пояс", "timezone", "profile"), {"partner": "profile", "buyer": "profile", "admin": "profile"}),
)

STATUSES = (
    (("пауз", "приостанов", "paused"), "paused"),
    (("в работе", "running", "in progress"), "in_progress"),
    (("активн", "active"), "in_progress"),
    (("заверш", "закрыт", "finished"), "finished"),
    (("ожида", "рассмотр", "ждут", "ждёт", "ждет", "waiting", "awaiting", "pending"), "pending"),
    (("отклон", "rejected"), "rejected"),
    (("одобрен", "approved"), "approved"),
)

ACTIVE_IS_ACTIVE = {"team", "companies", "users"}

KINDS = (
    (("вывод", "выплат", "withdraw", "payout"), "withdrawal"),
    (("пополн", "депозит", "deposit", "top-up", "top up"), "deposit"),
)

KIND_LISTS = {"funds", "balance_requests"}

ASKS_DATA = ("сколько", "какие", "какой", "какая", "покажи", "список", "есть ли", "мои", "мой", "моих", "сейчас", "статус", "how many", "which", "show", "list", "my ", "status")

ASKS_ROWS = ("какие", "каких", "покажи", "список", "перечисли", "назови", "which", "show", "list", "name the")

ASKS_COUNT = ("сколько", "how many", "how much")

ASKS_HOW = ("как ", "где", "почему", "зачем", "что значит", "что такое", "how ", "where", "why", "what is", "what does")


def _section(heard: str, role: str) -> str | None:
    for words, names in SECTIONS:
        if role in names and any(word in heard for word in words):
            return names[role]
    return None


def _filters(heard: str, name: str) -> dict[str, str]:
    found: dict[str, str] = {}
    for words, status in STATUSES:
        if any(word in heard for word in words):
            found["status"] = "active" if status == "in_progress" and name in ACTIVE_IS_ACTIVE else status
            break
    if name in KIND_LISTS:
        for words, kind in KINDS:
            if any(word in heard for word in words):
                found["kind"] = kind
                break
    return found


def _cabinet(question: str, heard: str, role: str) -> dict[str, dict]:
    name = _section(heard, role)
    if name is None or name not in ENDPOINTS:
        return {}
    latest = question.lower()
    wants_data = any(word in latest for word in ASKS_DATA) or not any(word in latest for word in ASKS_HOW)
    if not wants_data:
        return {}
    found = {"cabinet_read": read(name, where=_filters(heard, name))}
    counting = any(word in latest for word in ASKS_COUNT) or "статус" in latest or "status" in latest
    if counting and not any(word in latest for word in ASKS_ROWS if word not in ("каких",)):
        found["cabinet_read"].pop("data", None)
    if any(word in latest for word in ASKS_HOW):
        found["search_base"] = json.loads(search_base.invoke({"question": question}))
    return found


def gather(question: str, role: str, today: str, history: list[str]) -> dict[str, dict]:
    """The server catalog: which question calls which existing read."""
    heard = question.lower() if not _fragment(question) else " ".join([*history, question]).lower()
    latest = question.lower()
    if any(phrase in latest for phrase in ("что сегодня", "как сегодня", "что у меня сегодня", "на дашборде", "what's today", "how is today")):
        return {"today_board": json.loads(today_board.invoke({"day": today}))}
    if any(word in heard for word in ("постбек", "постбэк", "postback")):
        return {"postbacks": json.loads(list_postbacks.invoke({}))}
    if any(word in heard for word in ("оффер", "офер", "offer", "деманд", "demand")):
        return {"offers": json.loads(list_offers.invoke({}))}
    about_wallet = any(word in heard for word in ("баланс", "денег", "деньги", "на счёте", "на счете", "остаток", "balance", "my money"))
    about_topup = any(word in heard for word in ("пополн", "deposit", "top up", "top-up", "topped", "зачисл"))
    asks_when = any(word in latest for word in ("когда", "when"))
    if role != "admin" and (about_topup or (asks_when and about_wallet and "лид" not in heard)):
        return {"wallet_movements": json.loads(wallet_movements.invoke({"deposits_only": about_topup}))}
    about_revenue = any(word in latest for word in ("выруч", "заработ", "revenue", "earned"))
    if about_revenue:
        day = today if any(word in latest for word in ("сегодня", "today")) else ""
        return {"wallet_movements": json.loads(wallet_movements.invoke({"day": day}))}
    about_flow = any(word in heard for word in ("лид", "заплат", "paid", "payout", "spend"))
    if about_wallet and not about_flow:
        return {"account_balance": json.loads(account_balance.invoke({}))}
    count = any(word in heard for word in ("сколько", "how many", "how much", "сегодня", "today"))
    about_numbers = any(word in heard for word in ("лид", "lead", "заплат", "paid", "payout", "spend", "sold", "конвер"))
    if count and about_numbers:
        return {"period_stats": json.loads(period_stats.invoke({"from_day": today, "to_day": today}))}
    if any(word in heard for word in ("по странам", "by country", "разрез", "breakdown")):
        group = "country"
        for name in ("vertical", "source", "model", "company"):
            if name in heard:
                group = name
        return {"breakdown": json.loads(breakdown.invoke({"from_day": today, "to_day": today, "group": group}))}
    if role == "buyer" and any(word in heard for word in ("слать", "отправ", "send", "пример", "sample", "is_test", "/v1/lead")):
        found = {"send_example": json.loads(send_example.invoke({}))}
        if any(word in latest for word in ASKS_HOW):
            found["search_base"] = json.loads(search_base.invoke({"question": question}))
        return found
    cabinet = _cabinet(question, heard, role)
    if cabinet:
        return cabinet
    return {"search_base": json.loads(search_base.invoke({"question": question}))}


_LEDGER = re.compile(r"\d+\s+[A-Za-zА-Яа-яЁё]+")


def _document(text: str) -> bool:
    stripped = text.lstrip()
    listed = re.search(r"(?m)^\s*(?:[-*•]|\d+[.)])\s", text) is not None
    return listed or stripped.startswith("#") or "## " in text or "**" in text or "|---" in text or "| ---" in text


def _ledger(text: str) -> bool:
    return len(_LEDGER.findall(text)) >= 4 and text.count(",") >= 3


def _invented(question: str, answer: str, facts: str) -> bool:
    today = datetime.now(timezone.utc).date().isoformat()
    allowed = _numbers(facts) | _numbers(question) | {today, today[8:], today[5:7]}
    return bool(_numbers(answer) - allowed)


def inhuman(question: str, answer: str, facts: str) -> str | None:
    """Why this reply is not something a person would say. None when it is fine."""
    if not answer.strip():
        return "The answer is empty."
    if _tool_dump(answer):
        return "The answer is a tool call or raw JSON, not a spoken sentence."
    if _wrong_language(question, answer):
        return "The answer is not in the language of the question."
    if _document(answer):
        return "The answer pastes notes, markdown or a table."
    if _ledger(answer):
        return "The answer is a row of counters, not a spoken sentence."
    if _invented(question, answer, facts):
        return "The answer uses a number that was not in the facts."
    return None


def _rewrite(question: str, facts: str, reason: str) -> str:
    if _russian(question):
        system = (
            "Перепиши ответ кабинета. Весь ответ строго на русском, даже если факты на английском. "
            "Одно или два предложения. Только факты. Без markdown, JSON и списков."
        )
        human = f"Вопрос: {question}\nЧто не так: {reason}\nФакты:\n{facts}"
    else:
        system = (
            "Rewrite the cabinet reply entirely in English, even if the facts are in another language. "
            "One or two sentences. Use only the facts. No markdown, JSON, or lists."
        )
        human = f"Question: {question}\nWhat is wrong: {reason}\nFacts:\n{facts}"
    reply = get_llm().invoke([
        SystemMessage(content=system),
        HumanMessage(content=human),
    ])
    return (reply.text or "").strip()


def _translate(question: str, answer: str) -> str:
    if _russian(question):
        system = "Переведи текст на русский. Сохрани цифры и названия. Верни только перевод."
    else:
        system = "Translate the text into English. Keep numbers and names. Return only the translation."
    reply = get_llm().invoke([
        SystemMessage(content=system),
        HumanMessage(content=answer),
    ])
    return (reply.text or "").strip()


def _ensure_human(question: str, answer: str, payloads: dict) -> str:
    facts = json.dumps(payloads, ensure_ascii=False)
    text = answer
    for _ in range(2):
        reason = inhuman(question, text, facts)
        if reason is None:
            return text
        text = _rewrite(question, facts, reason)
    if _wrong_language(question, text):
        text = _translate(question, answer or text)
    if payloads.get("search_base", {}).get("found") is False and _wrong_language(question, text):
        return "В заметках этого нет." if _russian(question) else "The notes do not cover that."
    return text or answer


_THINK = re.compile(r"<think>.*?</think>", re.DOTALL | re.IGNORECASE)


def _spoken(text: str) -> str:
    """Qwen 3 puts the reasoning trace in the answer. The cabinet only gets the sentence."""
    return _THINK.sub("", text).strip()


def _reply(payload: Ask, role: str) -> Answer:
    today = datetime.now(timezone.utc).date().isoformat()
    page = payload.page.strip() or "/"
    try:
        prior = [turn.text for turn in payload.history]
        grounded = gather(payload.question, role, today, prior)
        language = (
            "Ответь по-русски. Факты ниже могут быть на английском, ответ всё равно на русском. Названия разделов и кнопок оставь как в кабинете, по-английски в кавычках."
            if _russian(payload.question)
            else "Answer in English."
        )
        question = (
            f"Today is {today} UTC. The user is on {page}.\n"
            f"{language}\n"
            f"Facts already gathered, use only these:\n{json.dumps(grounded, ensure_ascii=False)}\n"
            f"Question: {payload.question.strip()}"
        )
        messages = [("human" if turn.role == "user" else "ai", turn.text) for turn in payload.history]
        messages.append(("human", question))
        agent = build_agent(get_llm(), role)
        result = agent.invoke(
            {"messages": messages},
            config={"configurable": {"thread_id": f"{role}-{payload.id}"}},
        )
    except APIConnectionError as error:
        raise HTTPException(status_code=503, detail="The local model is not reachable.") from error
    messages = result["messages"]
    text = _spoken(messages[-1].text or "")
    payloads = {**grounded, **_tool_payloads(messages)}
    text = _ensure_human(payload.question, text, payloads)
    return Answer(answer=text, links=_links(payloads))


def _deliver(cookie: str, session: dict, payload: Ask, user_id: str) -> None:
    rider.cookie_header.set(cookie)
    rider.session_payload.set(session)
    role = (session.get("user") or {}).get("role") or ""
    try:
        result = _reply(payload, role)
        publish(user_id, {"id": payload.id, "answer": result.answer, "links": result.links})
    except HTTPException as error:
        detail = error.detail if isinstance(error.detail, str) else "The assistant could not answer."
        publish(user_id, {"id": payload.id, "error": detail})
    except Exception:
        publish(user_id, {"id": payload.id, "error": "The assistant could not answer."})


@router.get("/assistant/socket")
def socket(request: Request) -> dict:
    cookie = request.headers.get("cookie", "")
    if not cookie:
        raise HTTPException(status_code=401, detail="No session")
    rider.cookie_header.set(cookie)
    try:
        session = rider.get("/session")
    except rider.RiderError as error:
        raise HTTPException(status_code=error.status, detail=error.message) from error
    user_id = str((session.get("user") or {}).get("id") or "")
    role = (session.get("user") or {}).get("role") or ""
    if role not in {"admin", "partner", "buyer"} or not user_id:
        raise HTTPException(status_code=403, detail="This cabinet has no assistant")
    return {"token": connection_token(user_id), "channel": channel_for(user_id)}


@router.post("/assistant", response_model=Accepted, status_code=202)
def ask(payload: Ask, request: Request, background: BackgroundTasks) -> Accepted:
    cookie = request.headers.get("cookie", "")
    if not cookie:
        raise HTTPException(status_code=401, detail="No session")
    rider.cookie_header.set(cookie)
    try:
        session = rider.get("/session")
    except rider.RiderError as error:
        raise HTTPException(status_code=error.status, detail=error.message) from error
    user = session.get("user") or {}
    role = user.get("role") or ""
    user_id = str(user.get("id") or "")
    if role not in {"admin", "partner", "buyer"} or not user_id:
        raise HTTPException(status_code=403, detail="This cabinet has no assistant")
    payload.id = payload.id or str(uuid.uuid4())
    background.add_task(_deliver, cookie, session, payload, user_id)
    return Accepted(id=payload.id)
