# Mock tracking CRM for local push/pull of leads.

Accepts leads like a partner tracker, stores them in Postgres, and returns statuses.

## Run

```shell
make
```

App: http://tracking-dummy.leadmarket.io (or http://127.0.0.1:8099)  
Postgres: `localhost:5450`, db/user/password `tracking`.

## API

Partner traffic is matched by contract path, not `/v1/*`.

`POST {ingest_path}` — ingest. Body is `ingest_template` (partner `response_spec`), not `{status, data}`. Query `reject=1` or header `X-Dummy-Reject` returns `ingest_reject_template` (HTTP 200, `ok` fails). Adapters without a reject template answer 422.

`GET|POST {status_path}` — partner-shaped status list from `status_template`. Elnopy is GET: omit `page` for the full list; `?page=N` (1-based) returns 2 leads so a short/empty last page stops the puller. Trackbox is POST `/api/pull/customers`: JSON `from` windows the list (2 per page) and leftover leads add `nextToken`.

`GET /leads` — admin list (`created_at`, payload, `request_path`). POST `/leads` is Affapi ingest.

`PUT /v1/adapter-contract/{slug}` — ingest/status paths, headers/fields, `ingest_template`, `ingest_reject_template`, `status_template`, `status_values`.

Existing local DB: recreate Postgres volume so `etc/postgres/init.sql` loads all adapters, or create them in Dummy contracts. `ingest_template` is editable there.

`PUT /v1/leads/{id}/status` — set a string from that contract's `status_values`.

Swagger UI: http://127.0.0.1:8099/swagger.
