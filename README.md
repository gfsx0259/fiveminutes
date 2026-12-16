# Rider

Мультиорганизационный обмен лидами. Бизнес-схема в `BUSINESS.md`, состав и домены в `PLAN.md`, код в `CONVENTIONS.md`, закрытый стенд на отдельной тачке в `INFRA.md`. Как открыть этот стенд с другой машины: `STAGE.md`.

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

Поднять прокси и локальный DNS:

```bash
make -C local/traefik local
```

`dns` в `traefik/compose.local.yaml` — dnsmasq в сети хоста. Он отвечает на `rider.io`, `chase.io`, `marshall.io`, `e2e.io` и все их поддомены адресом `127.0.0.1`, остальные запросы отдаёт дальше. Chrome с Secure DNS этот dnsmasq не спрашивает, поэтому в `/etc/hosts` нужны явные имена:

```text
127.0.0.1 id.rider.io id.chase.io id.marshall.io owner.rider.io api.rider.io api.chase.io api.marshall.io buyer.chase.io partner.chase.io admin.chase.io buyer.marshall.io partner.marshall.io admin.marshall.io kafka.rider.io
```

После этого поднимаются сервисы Rider, все на сети `dev-leadmarket-network`:

```bash
docker compose -f local/infra/compose.yaml up -d
docker compose -f local/kratos/compose.yaml up -d
docker compose -f local/api/compose.yaml up -d
make -C local/dummy start
docker compose -f local/dashboard/compose.yaml up -d
```
