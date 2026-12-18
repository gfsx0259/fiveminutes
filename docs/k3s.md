# Стенд на k3s

Приложение крутится в k3s на том же сервере, где сейчас compose. Postgres, ClickHouse, Redis и Kafka остаются на серверах LeadMarket. Compose не удаляем, пока k3s не ответит на боевых хостах: контейнеры останавливаем, тома оставляем. Если кластер не взлетит, compose поднимается обратно.

Почту не подключаем. Courier в конфиге Kratos остаётся, SMTP пустой, пока не будет Postmark. Письма регистрации и сброса пароля до этого не уходят.

## Схема

```mermaid
flowchart LR
  subgraph gh [GitHub]
    repo[fiveminutes]
    act[Actions]
    ghcr[GHCR]
    repo --> act --> ghcr
  end

  subgraph stand [стенд]
    subgraph k3s [k3s]
      argo[Argo CD]
      ing[Traefik]
      dash[dashboard]
      ui[kratos-ui]
      kratos[oryd/kratos]
      api[API]
      workers[воркеры того же образа]
      cron[CronJob]
      argo --> ing
      ing --> dash
      ing --> ui
      ing --> kratos
      ing --> api
    end
    compose[compose: Postgres, Redis, ClickHouse, Kafka, Mailpit]
  end

  subgraph lm [LeadMarket]
    pg[(Postgres: app и kratos)]
    ch[(ClickHouse)]
    redis[(Redis)]
    kafka[(Kafka)]
  end

  ghcr --> argo
  repo --> argo
  api --> pg
  api --> ch
  api --> redis
  api --> kafka
  workers --> pg
  workers --> redis
  workers --> kafka
  kratos --> pg
  api --> kratos
```

Браузер ходит только в Traefik. Базы и Kafka в кластере не поднимаются.

## Кто что делает

GitHub Actions собирает образы, кладёт их в GHCR и записывает SHA в git. На стенд он не заходит и kubeconfig не видит.

Выкладывает Argo CD. Он стоит внутри k3s, читает этот репозиторий и подтягивает образы из GHCR.

Чарты и values лежат здесь же, не в отдельном репозитории и не в `local`. `local` остаётся compose для ноутбука. На стенде в compose остаётся только инфра: Postgres приложения, Postgres Kratos, Redis, ClickHouse, Kafka, ZooKeeper, Mailpit. API, воркеры, кабинет, Kratos и экран входа катятся в кластер. Контейнеры инфры не останавливаем.

```text
deploy/api/                         HTTP, воркеры, CronJob
deploy/dashboard/                   кабинет
deploy/kratos/                      Kratos и экран входа
deploy/envs/dev/values.yaml         адрес инфры для API
deploy/envs/dev/images/api.yaml     SHA образа API. Переписывает Actions
deploy/envs/dev/images/dashboard.yaml
deploy/envs/dev/images/kratos.yaml  SHA экрана входа. Сам Kratos — oryd/kratos, не наш образ
deploy/argocd/api.yaml
deploy/argocd/dashboard.yaml
deploy/argocd/kratos.yaml
deploy/argocd/dummy.yaml
```

Три Application, у каждого свой синк. Воркеры живут в приложении `api`: у них тот же образ, и новый SHA катит HTTP и воркеры вместе. Правка кабинета меняет только `images/dashboard.yaml`, и Argo перезапускает только `dashboard`.

Сейчас окружение одно, `dev`. Отдельный `stage` не заводим. Если позже появится настоящий прод, а этот кластер останется стендом, рядом кладётся `deploy/envs/prod/` и второе Application на каждый чарт. Пока этой пары нет, второй файл не создаём.

Секреты в git не пишем. Чарты читают уже существующий в кластере Secret.

После сборки workflow записывает SHA только тех образов, чей каталог в `apps/` изменился, и коммитит эти файлы. Коммит с тегами не запускает сборку снова: workflow смотрит на `apps/` и на себя. Тег `main` не используем как единственную метку.

Пакеты GHCR для приватного репозитория закрытые. Кластеру нужен `imagePullSecret` с правом чтения. Токен на запись пакетов из Actions не нужен: хватает `GITHUB_TOKEN` этого репозитория.

## Образы

Workflow `.github/workflows/images.yml` на `main` собирает только тот образ, чей каталог изменился. Ручной запуск собирает все три. Теги: SHA коммита и `main`.

| Образ | Контекст | Имя |
|---|---|---|
| API, воркеры, CronJob | `apps/api/`, цель `prod` | `ghcr.io/gfsx0259/fiveminutes/api` |
| Кабинет | `apps/dashboard/` | `ghcr.io/gfsx0259/fiveminutes/dashboard` |
| Экран входа | `apps/kratos/elements/` | `ghcr.io/gfsx0259/fiveminutes/kratos-ui` |

Кабинет собран как дашборд LeadMarket. Node делает `npm run build`, nginx раздаёт `dist`. Файлы из `/assets/` кэшируются, остальные пути Vue Router попадают в `index.html`. Адрес API в образ не зашит: кабинет собирает `api.<apex>` из хоста страницы.

Экран входа не зашит на один апекс. Публичный адрес Kratos страница берёт из хоста запроса.

`oryd/kratos:v25.4.0` не собираем. Конфиг — ConfigMap из `apps/kratos/kratos/kratos.yaml`. Флаг `--dev` на стенде не ставим.

## Что крутится в кластере

Namespace `rider`.

Один Deployment API. Двенадцать Deployment с тем же образом и другими командами:

| Имя | Команда |
|---|---|
| matcher | `php yii lead:match` |
| live-inject | `php yii live-day:inject` |
| team-alerts | `php yii team:budget-alerts` |
| desk-tasks | `php yii desk:tasks` |
| postbacks-dispatch | `php yii postback:dispatch` |
| postbacks | `php yii postback:deliver deliveries` |
| postbacks-retry | `php yii postback:deliver retry.1m` |
| crm-dispatch | `php yii crm:dispatch` |
| crm-push | `php yii crm:push deliveries` |
| crm-push-retry | `php yii crm:push retry.1m` |
| crm-pull | `php yii crm:pull` |
| balance | `php yii wallet:settle` |

Три CronJob раз в час, вместо Ofelia: `cron:offers:sync`, `cron:orders:sync`, `cron:leads:expire-stock`. `concurrencyPolicy: Forbid`.

Перед API на выкладку три Job:

1. `php yii migrate:up` в базу приложения.
2. `php yii clickhouse:migrate` в ClickHouse LeadMarket.
3. `kratos migrate sql` во вторую базу того же Postgres. Это не база приложения. Сейчас она живёт в контейнере `rider-pg`.

В кластере нет Postgres, ClickHouse, Redis, Kafka, ZooKeeper, Mailpit, Ofelia, Traefik из compose и kafka-ui. Mock CRM (tracking-dummy) крутится в кластере, его Postgres — отдельный контейнер compose на порту 5435.

## Ingress

Traefik, который ставится вместе с k3s. Правило на роль, без списка апексов. Приложение само берёт последние две части имени и собирает `api.<apex>` и `id.<apex>`.

| Правило | Куда |
|---|---|
| `HostRegexp(`^(admin\|partner\|buyer)\..+$`)` | dashboard, порт 80 |
| `HostRegexp(`^api\..+$`)` | API, порт 80 |
| `HostRegexp(`^id\..+$`)`, путь не `/self-service` и не `/sessions/whoami` | kratos-ui, порт 3000 |
| тот же `id`, эти пути | Kratos public, порт 4433 |

Отдельные маршруты с более высоким приоритетом, как в compose:

- `POST /v1/lead` и `POST /v1/leads/csv` идут в API с более жёстким лимитом.
- `POST /user/registration` пускает только доверенные адреса.
- На `id` отдельные лимиты у `POST` и `GET` на `/self-service/login`, `registration`, `recovery`, `verification`.

Порт 4434 Kratos наружу не открывается. PHP ходит на него по имени сервиса.

Сертификат правилом не заменяется. На каждый апекс нужен `*.<apex>` через DNS-01. Пока сертификата нет, хост приложения в кластер не попадает.

## Argo CD

UI: `https://argo.chase.io`. Сертификат — уже лежащий на стенде `*.chase.io` (mkcert). Traefik кластера терминирует TLS, Argo CD за ним слушает HTTP (`server.insecure`). Секрет `chase-wildcard` в namespace `argocd` собирается из этих файлов. Ключ в git не кладётся.

Постановка: `local/scripts/install-argocd.sh`. С ноутбука:

```bash
ssh root@HOST 'bash -s' < local/scripts/install-argocd.sh
```

На ноутбуке dnsmasq отдаёт `*.chase.io` на `127.0.0.1`. Чтобы браузер открыл стенд, а не локальный Traefik, в `/etc/hosts` нужна строка `2.29.205.3 argo.chase.io`.

## Headlamp

Веб-интерфейс кластера: `https://kube.chase.io`. Kubernetes Dashboard архивирован, вместо него Headlamp. Lens на машины ставить не нужно.

Постановка: `local/scripts/install-headlamp.sh`. Вход — токен Kubernetes, права те, что у этого токена. Сам под Headlamp прав на кластер не имеет. Сертификат тот же `*.chase.io`. В `/etc/hosts` рядом с Argo: `2.29.205.3 kube.chase.io`.

## Как поставить кластер

Машина уже есть: её не создаём через Terraform. Повторяемая часть — поставить k3s на любой Linux с SSH. Это `local/scripts/provision-k3s.sh`. Скрипт ставит однонодовый k3s вместе с Traefik, и тот забирает порты 80 и 443. Чужой прокси на этих портах нужно остановить до запуска. На стенде это контейнер compose Traefik. Если кластер уже стоит без Traefik, повторный запуск скрипта снимает `--disable=traefik` и перезапускает k3s.

На самой машине, от root:

```bash
./local/scripts/provision-k3s.sh
```

С ноутбука:

```bash
ssh root@HOST 'bash -s' < local/scripts/provision-k3s.sh
```

Повторный запуск ничего не переустанавливает, если `k3s` уже работает. API кластера слушает 6443. Kubeconfig: `/etc/rancher/k3s/k3s.yaml`.

## Переключение

1. Образы собираются этим workflow.
2. На стенде гасится только compose Traefik. Инфра в compose остаётся.
3. k3s со своим Traefik забирает 80 и 443.
4. Ставится Argo CD (`local/scripts/install-argocd.sh`). UI: `https://argo.chase.io`.
5. Секреты стенда кладутся в кластер скриптом `local/scripts/stage-cluster-secrets.sh`. В git их нет.
6. Контейнеры приложений останавливаются (`docker stop`, без удаления). Postgres, Redis, ClickHouse, Kafka, ZooKeeper, Mailpit и Postgres Kratos остаются.
7. Argo CD синкает три приложения из `deploy/argocd/`: `api`, `dashboard`, `kratos`. Поды ходят в compose-инфру по `10.42.0.1`.
8. Если кластер не отвечает, остановленные контейнеры запускаются снова (`docker start`). `down -v` не делаем.

Пока воркеры живут и в compose, и в кластере, они читают одну группу Kafka и одну базу. Сообщения разойдутся пополам, почасовые задачи спишут и протухнут дважды. Старые воркеры гасятся до старта новых.

Из пода хост — это `10.42.0.1`, адрес `cni0`. С живого пода на стенде открываются Postgres `10.42.0.1:5432`, Postgres Kratos `:5434`, Redis `:6382`, Kafka `:9092`, ClickHouse `:8124`. Этот адрес пишется в `deploy/envs/dev/values.yaml`.

`make` подставляет его в публикацию портов, если интерфейс `cni0` есть (`RIDER_BIND_ADDR`). На ноутбуке без k3s остаётся `127.0.0.1`. Kafka на порту 9092 объявляет клиентам тот же адрес, иначе после первого подключения брокер отправит их на `localhost`.
