# Approvals — как устроено сейчас (11.12.2026)

Срез живого кода: админская очередь решений. Live только вкладка Caps (модерация `Offer`). Wallets, Checks и Decided пока на демо-данных `adminDemo` с баннером preview.

## 1. Коротко

- Страница `/approvals`, только `role === admin`. В меню: Control → Approvals. Кнопка «All offers» ведёт на `/offers` (маршрут есть, в меню админа скрыт).
- Cap request в продукте — это pending-оффер байера. Approve открывает объём под поставку (`Offer::hasRoom()` только у `approved`). Risk score — подсказка, не блок.
- Решение: `POST /offers/{id}/approve|reject`. Текст причины из диалога на API **не уходит** (тело `{}`).
- Бейджи в навбаре и Attention на дашборде по Approvals всё ещё считают **демо**, не `GET /approvals/caps`.

## 2. Вход и вкладки

| Что | Где |
| --- | --- |
| Страница | `dashboard/src/pages/AdminApprovals.vue` |
| Роут | `dashboard/src/router.ts` — `beforeEnter: adminOnly` |
| Нав | `dashboard/src/navigation.ts` — секция Control у admin |
| Store Caps | `dashboard/src/stores/approvals.ts` |
| UI-модель / сортировка / демо-хелперы | `dashboard/src/components/admin/approvals/approvalsModel.ts` |

Вкладки (`?tab=`): `caps` \| `wallets` \| `checks` \| `decided`. Не-caps показывают `AdminPreviewBanner`.

| Вкладка | Данные | Что видит менеджер |
| --- | --- | --- |
| **Caps** | Live API | Pending-офферы, KPI риска, сортировка, Approve/Reject |
| **Wallets** | Demo | Новые payout-кошельки на verify |
| **Checks** | Demo | Пары компаний с общими wallet/IP/Telegram/email |
| **Decided** | Demo | Последние решения + undo в рамках сессии (`journal`) |

## 3. Caps — API и домен

### Эндпоинты (`api/config/common/routes.php`)

| Метод | Путь | Обработчик |
| --- | --- | --- |
| `GET` | `/approvals/caps` | `MarketController::approvalCaps` → `Cabinet::approvalCaps` |
| `POST` | `/offers/{id}/approve` | `OfferDesk::approve` |
| `POST` | `/offers/{id}/reject` | `OfferDesk::reject` |

Создание оффера байером: `POST /offers` (`OfferDesk::open`, статус `pending`). Список для `/offers`: `GET /offers`. Байерский вид кап: `GET /caps` — другая поверхность, не Approvals.

### Ответ `GET /approvals/caps`

```json
{
  "summary": {
    "waiting": 0,
    "averageRisk": null,
    "approvedThisWeek": 0,
    "rejectedThisWeek": 0,
    "oldestWaitingMs": null,
    "highRisk": 0
  },
  "items": [ /* CapApprovalItem */ ]
}
```

Pending: `OfferRepository::findPendingByOrganization` (статус `pending`, старые сверху). Недельные KPI: офферы, созданные за 7 дней, со статусом approved/finished vs rejected.

Элемент карточки (фронт `CapApprovalItem`): объём, stock/day, гео, вертикаль, трафик, цена, preset/buyer CR, статистика решений по лидам, buyer, `pastCaps`, fulfilment, `risk { score, level, factors }`, `waitingMs`.

### Решение

`OfferDesk::decide` — только админ, оффер своей организации, только из `pending` → `approved` или `rejected`. Persist через entity manager. После approve оффер может получать поставку; pending/rejected — нет. Дневные pending в конце дня истекают как rejected; approved day caps доходят до finished (`Offer::expire`). Stock-офферы так не истекают.

Параллельный путь без risk-UI: страница `/offers` → `market.moderateOffer` бьёт в те же POST.

## 4. Risk score

`api/src/Context/Market/CapRiskScorer.php` — подсказка для списка Caps. Overlaps и wallet-сигналы в прод-скор **не входят** (пока нет в проде).

- Старт **+20**, clamp 0–100.
- Уровни: low `< 35`, medium `35–59`, high `≥ 60`.
- Факторы: возраст аккаунта, доля недопоставленных прошлых finished-кап (тот же buyer × vertical × geo × traffic, до 10), gap real CR vs preset CR, большой объём (`≥ 150`) на молодом аккаунте.

На карточке — gauge и топ факторов; полный разбор — `RiskBreakdown.vue`.

## 5. UI Caps

Компоненты в `dashboard/src/components/admin/approvals/`:

| Файл | Роль |
| --- | --- |
| `CapRequestCard.vue` | Карточка: факты оффера, past caps, risk, Approve/Reject |
| `CapDecisionDialog.vue` | Подтверждение; reason обязателен при reject **или** high risk (≥ 5 символов) |
| `useCapActions.ts` | Диалог → store `decide` (reason в API не шлётся) |
| `RiskGauge.vue` / `RiskBreakdown.vue` | Визуал и лист скоринга |

KPI: Waiting now, Average risk (+ high), Approved/Rejected this week, Oldest waiting. Сортировка: `risk` (score desc, затем waiting) или `waiting`. Таймер на странице раз в 30 с обновляет `waitingMs` без полного reload.

## 6. Демо-вкладки (пока не live)

- Wallets / Checks / Decided — мир `adminDemo` (`pendingApprovals`, overlaps, decided list).
- Undo решений — in-memory `decisionLog` / `journal`, только сессия браузера.
- `ResponsibleLine` показывает демо-«ответственных» (caps → accounts/fraud, wallets → money, checks → fraud).

Когда эти вкладки пойдут в прод, нужно отдельно: API, запись причины/заметки, живые бейджи и Attention вместо demo counts.

## 7. Связь с Offers и Caps

```text
байер POST /offers (pending)
        ↓
Approvals → Caps  (обогащённый review + risk)
   или /offers    (простой Approve/Reject в таблице)
        ↓
approve → Offer.approved → hasRoom → поставка
        ↓
finished → pastCaps для следующего скоринга
```

`GET /caps` и редирект `/caps` → `/demands` — кабинет байера, не эта страница.
