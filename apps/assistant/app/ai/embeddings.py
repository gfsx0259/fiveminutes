from functools import cache

from openai import OpenAI

from app.config import settings


@cache
def _client() -> OpenAI:
    return OpenAI(
        api_key=settings.embedding_api_key or settings.chat_model_api_key,
        base_url=settings.embedding_base_url,
    )


def embed(texts: list[str]) -> list[list[float]]:
    kwargs: dict = {
        "model": settings.embedding_model,
        "input": texts,
    }
    if settings.embedding_dimensions and "openrouter.ai" in (settings.embedding_base_url or ""):
        kwargs["dimensions"] = settings.embedding_dimensions

    response = _client().embeddings.create(**kwargs)
    vectors = [item.embedding for item in sorted(response.data, key=lambda item: item.index)]
    if vectors and len(vectors[0]) != settings.embedding_dimensions:
        raise ValueError(
            f"Embedding size {len(vectors[0])} != {settings.embedding_dimensions}"
        )
    return vectors
