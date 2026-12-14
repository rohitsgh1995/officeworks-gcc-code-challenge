# AI usage

## Tools and models

- **Claude Code** (VS Code extension) running **Claude Opus 5.5**, for planning, code, tests,
  Docker/CI config and first drafts of these docs.
- The agent ran commands itself (Composer, npm, PHPUnit, Vitest, Docker) and I reviewed the
  output. Nothing was committed without the relevant test suites and lint passing, and the Docker
  stack was exercised by hand (every acceptance criterion, plus rate limiting and email escaping)
  before it was committed.

## Agent instructions and plan

I gave the agent a `CLAUDE.md` with the rules it had to follow on every change:

- the boundaries: no Fake Store field names outside the adapter, and components never call
  `fetch`
- the commands that must pass before a change counts as done
- coding standards: strict types, validation at the edge, a 503 for upstream failures, no PII
  in logs
- one acceptance-criterion test per layer
- commit message conventions

It's kept local rather than committed. The rules it enforces are visible in the code, the tests
and the commit history.

Before any code, the plan was a short functional spec that turned each acceptance criterion
into API endpoints, screen behaviour and the tests that prove it. The API table and the
criterion-to-test mapping in the README come from that spec. The build order followed it:

1. Scaffold commit on `main`, so the PR diff contains only project code.
2. Backend, bottom-up: domain and Fake Store adapter → read endpoints → enquiries, with tests in
   each commit.
3. Frontend: app shell and pages, then the enquiry form.
4. Docker Compose, then CI, then docs.

## Moments that shaped the solution

1. **Starting from the brief, not the stack.** The first instruction was to read the challenge
   PDF and build it on Laravel + React. The agent turned the acceptance criteria into a spec with
   explicit assumptions before scaffolding anything. That is where "top rated = the owner's picks"
   and "every search word must match" were decided.
2. **Probing the real upstream before writing the adapter.** Fetching `/products` and
   `/products/999` from Fake Store showed that unknown ids return 200 with an empty body. The
   adapter therefore looks ids up in the cached list. The real payload also became the test
   fixture, so tests run against the actual data shape rather than a guess.
3. **Keeping the PR reviewable.** The untouched framework scaffolds went into a single commit on
   `main`, and the work went onto a feature branch in small commits. Where one file belonged to
   two commits, the partial version was staged directly. Every intermediate commit was checked
   out in a throwaway worktree and its tests run, so each one builds and passes on its own.
4. **One definition of "top rated".** Instead of separate rules for the home and category pages,
   there is one ranking (curated picks first, then customer rating) with one unit test suite. That
   makes the behaviour easy to explain and to change.
5. **Reading the framework before trusting it.** Before writing the Dockerfile, the agent read
   Laravel's `ServeCommand` and found that without `--no-reload` it strips unknown environment
   variables and ignores `PHP_CLI_SERVER_WORKERS`. Without that flag the container would have
   silently ignored the Compose config.

## Where the AI got it wrong, and how it was caught

| What went wrong | How it was caught | Fix |
|---|---|---|
| Scaffolded the plain TypeScript Vite template instead of React: PowerShell swallowed the `--template react-ts` argument | The generated files were `main.ts` and `counter.ts`, not `.tsx` | Re-ran the scaffold from bash and checked the file list |
| `composer update laravel/pint` reported success but the security advisory was still there | Re-ran `composer audit` instead of trusting the update output | The patched Pint needs PHP 8.3. Since Pint is dev-only and isn't in the image, it's a documented, scoped audit ignore |
| The "upstream errors aren't cached" test was wrong twice: a second `Http::fake()` adds stubs rather than replacing them, and the replacement closure captured its flag by value | Reading the test before running it; as written it could never have seen the recovery it claimed to test | A stateful fake with the flag captured by reference |
| A test named "…without calling upstream" never asserted that | Review of the test names against their assertions | Added `Http::assertNothingSent()` |
| Backend tests passed only because of the local `.env`: `APP_DEBUG=true` leaked into the error-shape tests, and `php artisan test` warns when `.env` is missing | Running the suite with `.env` moved aside, to mimic CI | Pinned `APP_DEBUG=false` in `phpunit.xml`; CI creates `.env` from the example |
| The first CI smoke test called `/api/categories`, so CI would fail whenever fakestoreapi.com was slow or blocked | Asked what the smoke test was actually meant to prove | It now checks the SPA and nginx→Laravel routing with a request that never goes upstream |
| A test helper wrote to a module-level variable during render | `oxlint` | Moved into an effect |
| The first two backend commits couldn't run their tests: deleting Laravel's example tests left `tests/Feature` empty, git dropped it, and PHPUnit refused to start | Checking out each commit in isolation and running its suite | Rebuilt the (unpushed) branch with placeholders that the next commits replace |

## Time spent

| Activity | Time |
|---|---|
| Planning: reading the brief, choosing the stack, scaffolding, probing Fake Store, writing the spec | ~20 min |
| Building: backend, frontend, Docker, CI (tests written alongside the code) | ~35 min |
| Testing: suite runs, Docker smoke tests, checking each commit in isolation | ~15 min |
| Reviewing: docs, running the app locally in dev and Docker modes, final checks, PR | ~20 min |
| **Total** | **~1 h 30 min** |

That's wall-clock time from about 21:08 to 22:35 IST on 14 Dec 2026, inside the 2–3 hour
time-box. The commit timestamps show the progression.
