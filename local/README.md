# Локальный compose и стенд

Как поднять Rider на своей машине. Описание закрытого стенда: [INFRA.md](INFRA.md). Как открыть его с другой машины и выложить код: [STAGE.md](STAGE.md). Доступы: [docs/access/ACCESS.md](../docs/access/ACCESS.md).

Локально имена `*.rider.io`, `*.chase.io`, `*.marshall.io` и `*.e2e.io` открываются по HTTPS. Единственный вход на 80 и 443 — Traefik. API, кабинет, Kratos и Kafka UI свои порты наружу не публикуют: Traefik выбирает контейнер по заголовку `Host`.

## Локальный Traefik

У Rider свой прокси: `local/traefik/compose.yaml`, образ `traefik:v3.6.25`. Провайдер Docker смотрит сокет и сеть `dev-leadmarket-network`, файловый провайдер читает `local/traefik/dynamic`. Вход `http` слушает 80, вход `https` слушает 443. К `meta` он не привязан.

Порты 80 и 443 у машины одни. Прокси Lead Market (`leadmarket-proxy` в `meta`) и этот прокси вместе не живут: перед запуском Rider остановите чужой, `make local` проверит это и скажет, кто держит порт. Сеть `dev-leadmarket-network` общая. Мок CRM — свой, в `apps/dummy`: база `tracking` в Postgres из `local/infra`, кабинет ходит на `http://localhost:8099`, с других контейнеров он же доступен как `http://tracking-dummy`. Через Traefik он открывается как `https://dummy.rider.io`.

Сеть одна на все локальные compose Rider. Если её ещё нет:

```bash
docker network create dev-leadmarket-network
```

Сертификаты выпускает mkcert, по одному вайлдкарду на апекс. Нужен `mkcert` в `PATH`. Корневой CA mkcert стоит в `~/.local/share/mkcert` и добавлен в доверенные системы и браузера, это тот же CA, что лежит в `local/traefik/cert/rootCA.pem`. Файлы сертификатов лежат в `local/traefik/cert` и в git не входят, `make -C local/traefik certs` выпускает недостающие. Traefik берёт их из `local/traefik/dynamic/tls.yml`:

- `*.rider.io`
- `*.chase.io`
- `*.marshall.io`
- `*.e2e.io` (организация приёмочных тестов из `e2e/`)

Один сертификат покрывает один уровень (`id.chase.io`, `buyer.chase.io`, `api.chase.io`). Имя `a.b.chase.io` он не покрывает.

На ноутбуке имена отдаёт dnsmasq из `local/traefik/compose.local.yaml`. Он отвечает на `rider.io`, `chase.io`, `marshall.io`, `e2e.io` и все их поддомены адресом `127.0.0.1`, остальные запросы отдаёт дальше. Записи в `/etc/hosts` не нужны.

```bash
make local
```

На стенде dnsmasq не запускается. Та же пачка сервисов без него:

```bash
make up
```
