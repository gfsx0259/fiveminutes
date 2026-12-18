from pathlib import Path

from pydantic_settings import BaseSettings, SettingsConfigDict


BASE_DIR = Path(__file__).resolve().parent.parent


class Settings(BaseSettings):
    chat_model_api_key: str = "ollama"
    chat_model: str = "qwen2.5:7b"
    chat_model_provider: str = "openai"
    chat_model_base_url: str = "http://127.0.0.1:11434/v1"
    llm_max_output_tokens: int = 1024
    llm_timeout: int = 180
    embedding_model: str = "bge-m3"
    embedding_dimensions: int = 1024
    embedding_base_url: str = "http://127.0.0.1:11434/v1"
    embedding_api_key: str = ""
    database_url: str = "postgresql+psycopg://assistant:assistant@127.0.0.1:5440/assistant"
    max_distance: float = 0.45
    guide_max_distance: float = 0.5
    own_role_bonus: float = 0.04
    rider_api_base: str = "https://api.chase.io"
    rider_api_verify: bool = False
    centrifugo_api_url: str = "http://centrifugo:8000/api"
    centrifugo_api_key: str = "rider-dev-centrifugo-api-key"
    centrifugo_secret: str = "rider-dev-centrifugo-secret"
    docs_dir: str = str(BASE_DIR.parent.parent / "docs")

    model_config = SettingsConfigDict(
        env_file=BASE_DIR / ".env",
        case_sensitive=False,
        extra="ignore",
    )


settings = Settings()
