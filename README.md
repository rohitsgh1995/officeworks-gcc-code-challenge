# Product Catalogue PoC

A product catalogue that customers can browse, search and enquire about. It is a Laravel 12 JSON
API with a React 19 + TypeScript single-page app, backed by the
[Fake Store API](https://fakestoreapi.com) for now.

- **Run it:** `docker compose up --build`, then open <http://localhost:8080>
- **Sales inbox:** <http://localhost:8025> (Mailpit catches every enquiry email)
- **Decisions and assumptions:** [DECISIONS.md](DECISIONS.md)
- **How AI was used:** [AI_USAGE.md](AI_USAGE.md)

## Quick start

Requirements: Docker Desktop (or Docker Engine with Compose v2). Nothing else, and no accounts.

```bash
docker compose up --build
```

The first build takes about 2–3 minutes. When it's up:

| URL | What |
|---|---|
| <http://localhost:8080> | The catalogue |
| <http://localhost:8080/api/products/featured> | The API, through the same origin |
| <http://localhost:8025> | Mailpit, acting as the sales inbox |

No configuration is needed. To change the featured products, sales inbox address or ports, copy
`.env.example` to `.env` and edit it, then run `docker compose up --build` again.

### Walkthrough of the acceptance criteria

1. **Home page:** the five "Top rated" products are the ones listed in `CATALOGUE_FEATURED_IDS`
   (default `1,3,5,11,17`), in that order.
2. **Category page:** click a category in the header. You get a "Top rated" section (3 products)
   and "More in …" with the rest.
3. **Search:** type e.g. `jacket` and press **Search**. Only matching products are shown.
4. **Product page:** click any product tile.
5. **Enquiry:** on a product page click **Enquire**, fill in name and email, and send. You'll
   see "Thank you", and the email arrives in Mailpit with Reply-To set to the customer.

## Stack and why

| Layer | Choice | Why |
|---|---|---|
| Client | React 19 + TypeScript (Vite, React Router) | The brief prefers TypeScript. A typed client mirrors the API contract, so a backend change that breaks the UI fails the type check rather than the user. |
| Backend | PHP 8.2+ / Laravel 12 | It has what this brief needs built in: validation, an HTTP client with test fakes, caching, rate limiting, and a mailer whose provider (SMTP, SES, Postmark, …) is a config change. That keeps the custom code focused on the catalogue itself. |
| Local infra | Docker Compose: nginx, Laravel, Mailpit | One command and no paid services. nginx serves the SPA and proxies `/api`, so the browser only ever talks to one origin and never to Fake Store. |

## Architecture

```
Browser ──▶ nginx (web) ──┬──▶ /            React SPA (static build)
                          └──▶ /api/*  ──▶  Laravel (backend)
                                              │
                                              ├─ Http/Controllers   thin: validate, call, shape the response
                                              ├─ Catalogue/         Product, Category, TopRatedRanking
                                              │    └─ Contracts/ProductRepository  ◀── the seam
                                              │         └─ FakeStore/  adapter + mapper (only code that knows Fake Store)
                                              │                └──▶ fakestoreapi.com (cached)
                                              └─ Mail/ProductEnquiryMail ──▶ Laravel mailer ──▶ Mailpit / SES / …
```

The boundaries that matter:

- **Product data source.** Controllers depend on `ProductRepository` and our own `Product`
  type. Fake Store field names only exist in `app/Catalogue/FakeStore/`. A new source is a new
  adapter bound in `CatalogueServiceProvider`.
- **API contract.** `ProductResource` on the backend and `src/api/types.ts` on the frontend
  define the shape. Components never call `fetch`; they use `src/api/catalogue.ts`.
- **Look and feel.** Every colour, spacing and type value comes from `src/styles/tokens.css`.
- **Email provider.** Laravel's mailer, selected by `MAIL_MAILER`.

## API

All responses are JSON. Errors look like `{ "message": "...", "errors": { "field": ["..."] } }`.

| Method | Path | Notes |
|---|---|---|
| GET | `/api/products/featured` | The 5 featured products for the home page |
| GET | `/api/products?q=term` | Search. Every word must appear in the title, description or category (case-insensitive). Blank `q` returns everything. |
| GET | `/api/products/{id}` | 404 if unknown |
| GET | `/api/categories` | `[{ slug, name }]` |
| GET | `/api/categories/{slug}` | `{ category, top_rated, more }`; 404 if unknown |
| POST | `/api/enquiries` | `{ product_id, name, email, phone?, message? }`. Returns 202, 422 (validation), 429 (more than 5/min per IP) or 503 (mail transport down). |

If Fake Store is down or returns garbage, product endpoints answer `503` with a friendly message.
Upstream responses are cached for 10 minutes.

## Configuration

Backend settings live in `backend/.env.example` (local) and `docker-compose.yml` (Docker). The
ones you are likely to touch:

| Variable | Default | Purpose |
|---|---|---|
| `CATALOGUE_FEATURED_IDS` | `1,3,5,11,17` | The owner's "top rated" picks, in display order |
| `SALES_INBOX_ADDRESS` | `sales@example.com` | Where enquiries are sent |
| `CATALOGUE_DRIVER` | `fakestore` | Which product data adapter to use |
| `CATALOGUE_CACHE_TTL` | `600` | Seconds to cache upstream product data |
| `CATALOGUE_CURRENCY` | `AUD` | Currency label for prices (Fake Store doesn't provide one) |
| `MAIL_MAILER` | `log` locally, `smtp` in Docker | Email transport |
| `TRUSTED_PROXIES` | empty locally, `*` in Docker | So rate limiting sees the real client IP behind nginx |

Frontend: `frontend/.env.example` (`VITE_API_BASE_URL`, `VITE_API_PROXY_TARGET`).

## Running without Docker

Needs PHP 8.2+ with Composer, and Node 22.

```bash
# terminal 1: API on http://localhost:8000
cd backend
composer install
cp .env.example .env && php artisan key:generate
php artisan serve

# terminal 2: app on http://localhost:5173 (proxies /api to :8000)
cd frontend
npm ci
npm run dev
```

With `MAIL_MAILER=log`, enquiry emails are written to `backend/storage/logs/laravel.log`.

## Tests

```bash
cd backend && php artisan test           # 59 tests: unit + HTTP feature tests (Fake Store faked)
cd frontend && npm test                  # 37 tests: full-app tests through the router (API module mocked)
cd frontend && npm run lint && npm run build
```

CI (`.github/workflows/ci.yml`) runs both suites, Pint, oxlint, `composer audit`, a production
build, and a `docker compose up` smoke test.

| Acceptance criterion | Backend | Frontend |
|---|---|---|
| Home shows the 5 chosen products | `FeaturedProductsTest` | `HomePage.test.tsx` |
| Category shows top rated + additional | `CategoryTest` | `CategoryPage.test.tsx` |
| Search only shows matching products | `ProductSearchTest` | `SearchPage.test.tsx` |
| Product tile opens product details | `ProductShowTest` | `ProductPage.test.tsx` |
| Enquiry emails sales + shows Thank you | `EnquiryTest` | `EnquiryForm.test.tsx` |

Unit tests cover the ranking rules (`TopRatedRankingTest`), the Fake Store mapping including
float-to-cents conversion (`FakeStoreProductMapperTest`), form validation and the HTTP client.

## Project layout

```
backend/                  Laravel API
  app/Catalogue/          domain: Product, Category, TopRatedRanking, repository contract
  app/Catalogue/FakeStore adapter for the current data source
  app/Http/               controllers, form requests, API resources
  app/Mail/               enquiry email
  config/catalogue.php    featured ids, cache TTL, data source settings
  tests/                  Unit/, Feature/, Fixtures/fakestore-products.json
frontend/                 React app
  src/api/                typed API client (the only place that knows URLs)
  src/pages/              one component per route
  src/features/enquiry/   enquiry form + validation
  src/components/         layout, product tile/grid, shared UI
  src/styles/tokens.css   design tokens
docker-compose.yml        web (nginx + SPA), backend (Laravel), mailpit
```
