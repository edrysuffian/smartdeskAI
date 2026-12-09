# SmartDesk AI Ticket

Laravel app that auto-classifies support tickets and drafts agent replies.

Stack: **Laravel 13**, **PHP 8.3**, **MySQL**, **Node/npm**, **Laravel Breeze (Blade)**, database queue driver.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate

# Create MySQL database: smartdesk_ai_ticket
# Then set DB_* in .env (defaults assume root / no password)

npm install && npm run build
php artisan migrate --seed
php artisan queue:work
php artisan serve
```

Reviewers can run with no API key:

```bash
AI_DRIVER=fake
```

Docker (bonus):

```bash
docker compose up
```

## Agent login

| Field | Value |
|-------|-------|
| Email | `agent@smartdesk.test` |
| Password | `password` |

Public ticket form: `/`  
Agent dashboard: `/dashboard` (auth required)

## AI provider and model

Default driver is `fake` so the app works without credentials.

For real classification/drafts:

- **Primary recommendation:** OpenAI `gpt-4o-mini` — fast, cheap JSON mode, good enough for triage at ~300 tickets/day.
- Set `AI_DRIVER=openai` and `OPENAI_API_KEY=...`
- Optional Anthropic: `AI_DRIVER=anthropic` with `ANTHROPIC_API_KEY`
- Optional dual provider: `AI_DRIVER=fallback` tries OpenAI then Anthropic

Config lives in `config/ai.php`. Keys stay in `.env` only.

## Prompt injection defence

1. **Separated roles** — system instructions come from `resources/prompts/*.txt`; customer subject/message are wrapped in `CUSTOMER_TICKET_BEGIN/END` and sent as user content only.
2. **Allow-list validation** — model output is parsed into `TicketClassification` and every field is validated against PHP enums / length / language pattern. Values like `priority: critical` are rejected.
3. **Strict retry** — invalid JSON or invalid values trigger one retry with `classify_strict.txt`. Persistent failure sets `ai_status=failed` while keeping the ticket usable for agents.
4. **No trusted model side-effects** — controllers/jobs never call HTTP APIs directly; they go through `App\Contracts\TicketAiService`.

## Bad AI output / downtime handling

- HTTP timeout max 30s; retry 429 and 5xx up to 2 times with backoff via Laravel `Http::`.
- Invalid structured output → one stricter prompt → mark `failed`, log raw response, leave ticket editable.
- Draft replies are cached 10 minutes per ticket; generate-draft is rate-limited to 10/min/agent.
- Public form rate-limited to 5/min/IP.
- Every AI call is logged to `ai_requests` (no API keys stored).

Classification shape must match `expected-ai-output.json`. Validation rejects anything outside the allow-lists (e.g. `priority: critical`), missing fields, and non-JSON prose.

**Markdown fences:** if the model wraps JSON in ` ```json ... ``` `, `AiJsonParser` strips the fence and parses the object inside. We treat fenced JSON as recoverable (not a hard failure), then still run full DTO validation on the fields.

## Tests

```bash
php artisan test
```

Tests use `Http::fake()` / `Queue::fake()` and never hit a real AI API.

## Bonus features included

- Similar tickets via embeddings (OpenAI embeddings when a real key is present)
- Streaming draft endpoint (`/agent/tickets/{ticket}/draft/stream`)
- Simple FAQ RAG from `faq.txt`
- Second provider fallback (`AI_DRIVER=fallback`)
- `docker compose up` for app + queue worker + MySQL

## What I would improve

- Real token streaming from the provider (SSE from OpenAI) instead of chunking a completed draft
- Vector DB / pgvector for similarity at scale instead of in-PHP cosine over recent rows
- Multi-tenant orgs, attachment uploads, and email inbound parsing
- Stronger evaluation harness for classification accuracy on labelled tickets

## Hours spent

Approx. **6–8 hours** end-to-end (scaffold, AI layer, UI, seed data, tests, Docker, docs).

## AI coding tools used

Cursor / Composer assisted scaffolding, boilerplate, and test drafting. Architecture choices (interface + DTO validation, queue classification, fake driver, prompt files) were directed and reviewed line-by-line for the live review expectation.

## Submission checklist notes

- `composer install`
- `npm install && npm run build`
- `php artisan migrate --seed`
- `php artisan queue:work`
- `AI_DRIVER=fake`
- Prompt files in `resources/prompts/`
- `php artisan test` should pass
