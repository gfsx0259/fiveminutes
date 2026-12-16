from contextvars import ContextVar

import httpx

from app.config import settings


cookie_header: ContextVar[str] = ContextVar("rider_cookie", default="")
session_payload: ContextVar[dict] = ContextVar("rider_session", default={})


class RiderError(Exception):
    def __init__(self, status: int, message: str):
        super().__init__(message)
        self.status = status
        self.message = message


def get(path: str, params: dict | None = None) -> dict:
    response = httpx.get(
        f"{settings.rider_api_base.rstrip('/')}{path}",
        params=params,
        headers={"Cookie": cookie_header.get(), "Accept": "application/json"},
        timeout=30,
        verify=settings.rider_api_verify,
    )
    try:
        body = response.json()
    except ValueError:
        body = {}
    if response.status_code >= 400:
        message = body.get("error") if isinstance(body, dict) else None
        raise RiderError(response.status_code, message or f"Rider API {response.status_code}")
    return body if isinstance(body, dict) else {}
