# Decisions and assumptions

## Assumptions where the acceptance criteria were unclear

**"I have chosen 5 products to be top rated" means a curated list, not a calculation.**
The criterion says the owner *chose* them, so it's a config value (`CATALOGUE_FEATURED_IDS`),
shown in the order given. There's no admin UI yet, so changing the picks means changing an
environment variable. If a picked id disappears from the data source, its slot goes to the
next best customer-rated product rather than leaving a gap on the home page.

**"Top rated products for that category" uses the same ranking.** There is one definition of
"top rated" (`TopRatedRanking`): the owner's picks first, then customer rating, then number of
ratings, then id so the order is stable. A category page shows the top 3 under "Top rated" and
the rest under "More in …". I chose 3 because Fake Store categories only have 4–6 products, and
3 still leaves an "additional products" section for every category.

**Search matching.** It's case-insensitive, every word must appear somewhere in the title,
description or category name, and word order doesn't matter. I included descriptions because
the criterion says "text matching", not "title matching". The matching is substring-based, so
`men` also matches `women`. That's acceptable for a PoC on 20 products; a real search engine
would replace it (see "Growing beyond the PoC").

**A blank search does nothing.** The Search button with an empty box keeps you where you are.
The API treats a blank `q` as "no filter".

**Enquiry contact details.** Name and email are required; phone and message are optional. That
is the minimum sales needs to reply, and the email's Reply-To is set to the customer so sales can
just hit reply. An enquiry is about a single product.

**"The sales inbox will receive an email".** Locally that inbox is Mailpit. The address is
configurable (`SALES_INBOX_ADDRESS`). "Thank you" only appears once the mail transport has
accepted the message; if it fails, the customer sees an error and their input is kept.

**Prices and currency.** Fake Store prices have no currency. I've labelled them AUD (configurable)
and store money as integer cents from the adapter onwards, to avoid float rounding (for example
`9.85 * 100` is `984.999…` in floating point).

**Product images.** Image URLs from Fake Store are passed through and loaded from their CDN. The
constraint is that product *data* must go through our backend, and it does. An image URL is
content that our API returns. Serving images from our own S3/CloudFront is a later step.

**Fake Store's spelling of "jewelery"** is left as is; the brief says metadata isn't important yet.

## Requirements dropped or simplified

| What | Why |
|---|---|
| Enquiries aren't stored, only emailed | Avoids a database for the PoC. The risk is that an email accepted by the provider and then lost is gone. Persisting enquiries is my first "next day" item. |
| Email is sent during the request, not queued | No queue worker needed locally, and it lets "Thank you" mean "sent". The cost is that a slow mail provider means a slow response. |
| Featured products come from an env var, no admin UI | The criterion only needs the owner's choice to be respected. An admin UI is a separate feature. |
| No pagination | 20 products. The API shape (`data` envelope) leaves room to add `meta`/`links` later. |
| `php artisan serve` runs PHP in the container | Fine for a local PoC with 4 workers. Production would run FrankenPHP/Octane or php-fpm. Only the image's `CMD` changes. |
| No browser end-to-end tests | The frontend tests mount the whole app with the real router and only mock the API module, so they cover user flows. A Playwright run against `docker compose` is on the next-day list. |
| No SSR/SEO, i18n or analytics | Not asked for. They'd matter when this becomes a public site. |

## Growing beyond the PoC

The brief says the data source, the look and feel and the email provider will all change. Each
has a single place to change:

- **Data source.** Everything reads products through `App\Catalogue\Contracts\ProductRepository`
  and our own `Product` type. Fake Store specifics (URL, field names, its quirks) live in
  `app/Catalogue/FakeStore/`. To move to a PIM, a commerce platform or our own database, write
  another adapter and bind it in `CatalogueServiceProvider` (switched by `CATALOGUE_DRIVER`). A
  real catalogue would push search and category filtering down into that source instead of
  filtering in memory as the Fake Store adapter does today. The repository's method signatures
  already allow that.
- **Look and feel.** Colours, spacing, type and radii are design tokens in `tokens.css`, and
  components use class names rather than inline styles. A rebrand is mostly a token change; a
  redesign changes markup and CSS without touching data fetching, which lives in `src/api` and
  the `useAsync` hook.
- **Email provider.** Laravel's mailer already supports SES, Postmark, Resend, SMTP and others.
  Changing provider is `MAIL_MAILER` plus credentials, with no code change.
- **API contract.** `ProductResource` (PHP) and `src/api/types.ts` (TS) are the contract, so
  internal renames on either side don't leak. The frontend never sees Fake Store's shape.
- **AWS.** Both images are plain containers: the backend runs on ECS Fargate behind an ALB, and
  the SPA build goes to S3 + CloudFront with `/api/*` routed to the ALB (the same split nginx
  does locally). Mail goes through SES, the cache moves to ElastiCache, `APP_KEY` comes from
  Secrets Manager, and logs already go to stderr for CloudWatch.

## Things worth knowing

- `GET https://fakestoreapi.com/products/999` returns **200 with an empty body**, not 404. The
  adapter looks products up in the full (cached) list instead, so unknown ids are a proper 404.
- Upstream errors, timeouts and non-JSON responses (for example a Cloudflare page) become a 503
  and are **not** cached, so the next request tries again. Malformed items are skipped and logged
  rather than failing the whole page.
- The raw upstream payload is cached rather than mapped PHP objects, so a deploy that changes
  `Product` can't break on unserialising old cache entries.
- Rate limiting sits behind nginx, so the API trusts the proxy's `X-Forwarded-For`. Only nginx is
  published in Compose, which is what makes trusting it safe. A spoofed header from the browser
  doesn't get around the limit (checked manually against the running stack).
- Security basics: customer input is escaped in the HTML email (no markdown mail templates, so
  customer text can't become links); names can't contain line breaks (header injection);
  validation happens on both sides, with the server deciding; no customer PII is logged; no
  secrets are committed, and Docker generates a throwaway `APP_KEY` when none is given; nginx
  sends `nosniff`, `X-Frame-Options` and a referrer policy.
- `composer audit` has one ignored advisory: `laravel/pint`, a dev-only formatter that isn't in
  the Docker image. The patched release needs PHP 8.3, and the local baseline is 8.2. The reason
  is recorded in `composer.json`.

## With another day

1. Store enquiries and send the email from a queue (SQS) with retries, plus an idempotency key
   so a double-submit can't create two enquiries.
2. Spam protection on the public enquiry endpoint (a honeypot field, then Turnstile or similar).
3. Playwright tests for the five acceptance criteria against `docker compose up`, run in CI.
4. Generate the TypeScript types from an OpenAPI description of the API, so the contract can't
   drift.
5. Serve the last good catalogue when Fake Store is down (stale-while-revalidate) instead of a 503.
6. Request IDs and structured logs for tracing a customer's report through nginx and Laravel.
7. Move focus to the page heading on route changes, and run an axe accessibility check in CI.
8. Infrastructure as code (CDK or Terraform) for the AWS layout above.
