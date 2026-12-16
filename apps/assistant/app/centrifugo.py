import base64
import hashlib
import hmac
import json
import time

import httpx

from app.config import settings


def channel_for(user_id: str) -> str:
    return f"assistant:{user_id}"


def _b64(raw: bytes) -> str:
    return base64.urlsafe_b64encode(raw).rstrip(b"=").decode()


def connection_token(user_id: str) -> str:
    header = _b64(json.dumps({"alg": "HS256", "typ": "JWT"}, separators=(",", ":")).encode())
    payload = _b64(json.dumps({
        "sub": user_id,
        "exp": int(time.time()) + 3600,
        "subs": {channel_for(user_id): {}},
    }, separators=(",", ":")).encode())
    signature = hmac.new(
        settings.centrifugo_secret.encode(),
        f"{header}.{payload}".encode(),
        hashlib.sha256,
    ).digest()
    return f"{header}.{payload}.{_b64(signature)}"


def publish(user_id: str, data: dict) -> None:
    response = httpx.post(
        settings.centrifugo_api_url,
        headers={"X-API-Key": settings.centrifugo_api_key},
        json={"method": "publish", "params": {"channel": channel_for(user_id), "data": data}},
        timeout=10,
    )
    response.raise_for_status()
    body = response.json()
    if body.get("error"):
        raise RuntimeError(body["error"])
