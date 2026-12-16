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
    compose[compose остановлен, тома на месте]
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

Чарты и values лежат здесь же, не в отдельном репозитории и не в `local`. `local` остаётся compose для ноутбука и текущего стенда.

```text
deploy/rider/                 чарт всего релиза: API, воркеры, CronJob, кабинет, Kratos, Ingress
deploy/rider/values.yaml      общее, без секретов и без тегов
deploy/envs/dev/values.yaml   текущий кластер: хосты LeadMarket, апексы
deploy/envs/dev/images.yaml   только три SHA. Этот файл переписывает Actions
```

Сейчас окружение одно, `dev`: тот кластер, который поднимаем рядом с compose. Отдельный `stage` не заводим. Если позже появится настоящий прод, а этот кластер останется стендом, рядом кладётся `deploy/envs/prod/` с теми же двумя файлами и второе Application в Argo. Чарт тот же. Пока этой пары нет, второй файл не создаём.

Один чарт на релиз, потому что воркеры берут тот же образ, что и API, а Ingress и Kratos выкладываются вместе с ним. Argo Application смотрит на `deploy/rider` и подключает `values.yaml` и `images.yaml` своего окружения.

Секреты в git не пишем. Чарт читает уже существующий в кластере Secret.

После успешной сборки workflow ставит три SHA в `deploy/envs/dev/images.yaml` и коммитит. Argo видит коммит и синкает. Тег `main` не используем как единственную метку. Коммит с тегами не должен снова запускать сборку образов, иначе получится петля. Workflow собирает только при изменении `apps/` и самого workflow. Когда появится прод, тот же workflow допишет SHA и в `deploy/envs/prod/images.yaml`.

Пакеты GHCR для приватного репозитория закрытые. Кластеру нужен `imagePullSecret` с правом чтения. Токен на запись пакетов из Actions не нужен: хватает `GITHUB_TOKEN` этого репозитория.

## Образы

Workflow `.github/workflows/images.yml` на `main` и по ручному запуску собирает три образа. Теги: SHA коммита и `main`.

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

В кластере нет Postgres, ClickHouse, Redis, Kafka, ZooKeeper, Mailpit, Ofelia, Traefik из compose, kafka-ui и tracking-dummy.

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

Сертификат правилом не заменяется. На каждый апекс нужен `*.<apex>` через DNS-01. Пока сертификата нет, хост в кластер не попадает.

Пока compose держит 443, Ingress k3s смотрит на временное имя или port-forward.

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

Traefik для Ingress ставим отдельно, когда compose отдаст 80 и 443. До этого поды доступны через `kubectl port-forward`.

## Переключение

1. Образы собираются этим workflow.
2. k3s ставится на стенд и не занимает 443, пока compose жив.
3. Ставится Argo CD, в репозиторий кладутся манифесты.
4. Job миграций прогоняются против баз LeadMarket. Compose эти базы не пишет.
5. API, кабинет и вход проверяются через временное имя.
6. Compose останавливается (`stop`, не `down -v`).
7. Ingress забирает `api`, `admin`, `partner`, `buyer`, `id`.
8. Если k3s не отвечает, compose запускается снова, Ingress с этих хостов снимается.

Пока оба стека не остановлены по очереди, воркеры k3s и compose не читают одну группу Kafka и одну базу. Сообщения разойдутся пополам, почасовые задачи спишут и протухнут дважды.
