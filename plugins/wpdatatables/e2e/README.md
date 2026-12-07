# wpDataTables — Playwright E2E Automation

Playwright project for end-to-end testing of the **wpDataTables Premium** plugin. Covers table creation for every data source type (CSV, Excel, SQL, JSON, XML, Google Sheets, WP posts/DB, manual tables), running against a local WordPress site provisioned by [wp-docker](https://github.com/melogranoventures/wp-docker) — the same setup used by [ivyforms](https://github.com/melogranoventures/ivyforms).

---

## Prerequisites

- [Node.js](https://nodejs.org/) (LTS version)
- [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- [`wp-docker`](https://github.com/melogranoventures/wp-docker) cloned locally — this is the shared local WordPress hosting setup. If your checkout isn't at `~/Projects/wp-docker`, override `WP_DOCKER_DIR` in your `.env` (step 3 below).
- [VSCode](https://code.visualstudio.com/) (recommended)

---

## Setup

### 1. Clone the project

```
git clone git@github.com:melogranoventures/wpdatatables.git
cd wpdatatables/e2e
```

### 2. Install dependencies

```
npm install
npx playwright install
```

### 3. Environment configuration

Copy `.env.example` to create your `.env` file:

```
cp .env.example .env
```

The defaults already point at the local setup this README walks through — you only need to edit `.env` if your `wp-docker` checkout lives somewhere other than `~/Projects/wp-docker`, or if you want to point tests at a different WordPress site entirely (e.g. a remote/staging environment) via `BASE_URL`.

### 4. Add `wpdatatables.test` to your hosts file

The local site is served at `http://wpdatatables.test`, which only resolves once you add it yourself:

```
echo "127.0.0.1 wpdatatables.test" | sudo tee -a /etc/hosts
```

**Important:** make sure the line you add ends up on its own line. If your `/etc/hosts` doesn't already end with a newline, appending directly can glue your new entry onto the previous line (e.g. `## Local - End ##127.0.0.1 wpdatatables.test`), which silently fails to resolve. Open the file afterward and check the entry looks like a normal, separate line.

### 5. Google Sheets service account (optional)

The file `tests/fixtures/gs-service-account.json` is not version-controlled for security reasons. If it's missing, the **Google Sheet API** test automatically skips itself (it doesn't fail the suite) — you only need this if you specifically want that test to run. Everything else in the suite works without it.

**Option A — use the shared team key.** Ask on Slack — place the key in `tests/fixtures/` and update `GS_SERVICE_ACCOUNT_PATH` in `.env` if you put it somewhere else.

**Option B — create your own:**

1. Go to the [Google Cloud Console](https://console.cloud.google.com/) and create or select a project.
2. Enable the **Google Sheets API** for that project (APIs & Services → Library → search "Google Sheets API" → Enable).
3. Go to **IAM & Admin → Service Accounts → Create Service Account**. Any name is fine; no roles are required for read access.
4. Open the new service account → **Keys** tab → **Add Key → Create new key → JSON**. This downloads the key file.
5. Save it as `tests/fixtures/gs-service-account.json`.
6. The test reads a fixed test spreadsheet (`docs.google.com/spreadsheets/d/1k3G1k-0S1Uh0tx_Dzx5uYdSLFdN5escNhBESgbOV_Ik`). If it's not shared publicly, share it (Viewer access is enough) with the service account's email — it's the `client_email` field inside the downloaded JSON, looks like `xxx@yyy.iam.gserviceaccount.com`.

### 6. Run the one-time environment setup

From the **`wpdatatables` repo root** (not `e2e/`):

```
make setup
```

This provisions a dedicated `wpdatatables` site in `wp-docker` (isolated from `ivyforms` — separate DB, container, domain), mounts this repo into it as the live plugin, installs Composer dependencies, builds the scoped library (`bin/build-scoped-lib.sh`), installs WordPress, activates the plugin, copies the local JSON/XML test fixtures into the site's uploads folder, and installs the E2E npm dependencies. You only need to run this once — after that, the site persists like any other `wp-docker` site.

---

## Running the tests

### From the repo root (recommended)

```
make test          # headless — re-runs setup first (safe/no-op if already provisioned)
make test-remote    # headless — skips the setup step (site already running)
make test-open      # same as make test, with a visible browser
make test-ui        # interactive Playwright UI mode
```

### From the `e2e/` folder directly

```
npx playwright test
```

The first run automatically logs in and saves the session (`.auth/admin.json`) via an `auth` project that runs before the actual tests — you never need to log in manually, and it won't re-login on every single test.

### A single test

```
npx playwright test "CSV Table"
```

### UI mode / headed mode

```
npx playwright test --ui
npx playwright test --headed
```

### Viewing the HTML report

Run this from **`e2e/`**, not the repo root — the report lives at `e2e/playwright-report/`:

```
npx playwright show-report
```

---

## How authentication and test data work

- **Login**: `tests/auth.setup.js` runs once before the real tests (as its own Playwright project), logs in, and saves the session to `.auth/admin.json`. The rest of the suite reuses that session via `storageState` — no per-test login checks.
- **CSV/Excel fixtures**: uploaded into the WordPress Media Library by `auth.setup.js` (skipped if already present from a previous run).
- **JSON/XML/Nested JSON fixtures**: WordPress blocks `.json`/`.xml` uploads through the Media Library by default, so these are copied directly into `wp-content/uploads/e2e-fixtures/` by `scripts/setup-env.sh` and served as plain static files — no external network dependency for these three tests.
- **Google Sheets tests**: these two genuinely depend on live third-party services (Google's API and docs.google.com), since that integration is what's being tested — they can't be meaningfully self-hosted. Both auto-skip (rather than fail) if the relevant Google service is unreachable or the service account key isn't configured.

---

## Running in CI

The nightly workflow is `.github/workflows/e2e.yml`. It does not use `wp-docker`: it builds the
plugin ZIP with `build.sh`, brings up a throwaway WordPress with `e2e/docker-compose.ci.yml`,
installs and activates the built plugin, stages the JSON/XML fixtures, and runs this suite
against `http://localhost:8080`.

- **Schedule**: 03:00 UTC daily, plus **Actions → E2E → Run workflow**. Both triggers only exist
  on the default branch (`master`) — that is a GitHub rule, not a project choice.
- **Matrix**: `master` and `dev-master-4`. While `e2e/` lives only on `e2e-playwright-tests`, the
  workflow pulls the suite from the `e2e_ref` input (defaulting to that branch); once `e2e/` is
  merged into both, that fallback stops firing and the input can be dropped.
- **Inputs**: `php_version` (the `wordpress:` image variant, default `8.3`), `wp_version`
  (default `7.0.4`), `e2e_ref`.
- **Build PHP is pinned to 8.3** and is deliberately not the runtime PHP: `bin/php-scoper.phar`
  is v0.17.5 and aborts on PHP 8.4+.
- **Endpoints**: CI builds with `WDT_BUILD_ENV=staging`, so nightly runs keep `store-dev` and the
  staging BI gate. `WDT_STORE_URL` is an unguarded `define()`, so that choice can only be made at
  build time.
- **Artifacts** (7 days): `playwright-report-<ref>`, `e2e-diagnostics-<ref>` (traces, video,
  `junit.xml`, Apache and MariaDB logs, `wp-content/debug.log`) and the built ZIP.
- **Slack**: failures post to the `E2E_SLACK_WEBHOOK_URL` repo secret via
  `scripts/notify-slack-failure.py`. With no secret set the step exits quietly.

### Reproducing a CI run locally

```
# 1. Build the ZIP the way CI does (needs PHP 8.2/8.3 + Composer; use Docker if your PHP is newer)
mkdir -p /tmp/build/wpdatatables
rsync -a --exclude .git --exclude node_modules <repo>/ /tmp/build/wpdatatables/
WORKSPACE=/tmp/build WDT_BUILD_ENV=staging bash /tmp/build/wpdatatables/build.sh

# 2. Unpack and bring up the CI stack
mkdir -p /tmp/plugin && unzip -q /tmp/build/wpdatatables.zip -d /tmp/plugin
PLUGIN_DIR=/tmp/plugin WP_VERSION=7.0.4 PHP_VERSION=8.3 \
  docker compose -f e2e/docker-compose.ci.yml up -d --wait

# 3. Install WordPress, activate, stage fixtures — see the workflow steps of the same names

# 4. Run the suite
cd e2e && BASE_URL=http://localhost:8080 INTERNAL_BASE_URL=http://localhost npx playwright test

# 5. Tear down
docker compose -f e2e/docker-compose.ci.yml down -v
```

Setting `CI=1` locally switches the config to the CI profile (retries, `junit`/`json` reporters,
longer action and `expect` timeouts).

---

## Troubleshooting

- **`wpdatatables.test` doesn't resolve / connection refused**: check step 4 above (hosts file entry, and that it's on its own line).
- **Docker daemon not running**: `open -a Docker` and wait for it to start, then re-run `make setup`.
- **A test run seems to hang after finishing**: the HTML reporter opens a local report server on failure (`Serving HTML report at http://localhost:9323 — Press Ctrl+C to quit`) and keeps the terminal open until you close it. That's expected — the tests already finished; press `Ctrl+C`.
- **`make setup` re-runs Composer/scoped-lib build every time**: it shouldn't — that step is gated on a `lib/.wpdt-scoped` marker file inside the container. If it keeps re-running, the container may have been recreated; this is safe to let happen once.
- **No inline "Run test" ▶ buttons in VSCode**, even with the [Playwright Test for VSCode](https://marketplace.visualstudio.com/items?itemName=ms-playwright.playwright) extension installed: open the **Testing** panel (flask icon in the activity bar) — if you see `playwright.config.js [e2e] — disabled`, the extension has the `e2e` project toggled off by default. Click it (or use the eye/preview icon in the Test Explorer toolbar → "Select Playwright Projects") to enable it.

---

## Project structure

```
wpdatatables/
├── e2e/
│   ├── tests/
│   │   ├── auth.setup.js        # Logs in once, uploads CSV/Excel fixtures, saves session
│   │   ├── full_test.spec.js    # One test per data source type
│   │   ├── fixtures/            # CSV/Excel/JSON/XML fixtures + the (gitignored) GS key
│   │   └── helpers/             # One create*Table helper per data source type, plus shared:
│   │       ├── createPageWithShortcode.helper.js  # REST-API page creation (no Classic Editor)
│   │       ├── dismissUpdateModal.helper.js       # Dismisses the "Update version" popup if shown
│   │       ├── pickBsOption.helper.js             # Stable bootstrap-select dropdown picker
│   │       └── networkCheck.helper.js             # Reachability check used by the GS tests
│   ├── scripts/
│   │   ├── setup-env.sh         # Provisions the wp-docker site, copies fixtures, activates plugin
│   │   └── notify-slack-failure.py  # CI only: posts failed tests to a Slack webhook
│   ├── docker-compose.ci.yml    # CI only: throwaway WordPress + MariaDB (no wp-docker/Traefik)
│   ├── ci-php.ini               # CI only: memory_limit for the container
│   ├── .env.example
│   ├── playwright.config.js     # auth + e2e projects, workers: 1 (shared WordPress site)
│   └── package.json
├── build.sh                     # Builds the distributable ZIP(s); used by Jenkins and by CI
├── .github/workflows/e2e.yml    # Nightly + on-demand run of this suite
└── Makefile                     # make setup / test / test-open / test-ui / test-remote
```

---

## Test list

| Test | Description |
| --- | --- |
| Simple Table | Creates a simple table |
| CSV Table | Creates a table from a CSV file |
| EXCEL Table | Creates a table from an Excel file |
| Google Sheet API | Creates a table via the Google Sheets API — skips if unreachable or key not configured |
| Google Sheet Web | Creates a table via a Publish to Web link — skips if Google is unreachable |
| Imported Manual Table | Imports a table from a file |
| JSON Table | Creates a table from a JSON source (served locally) |
| Nested JSON Table | Creates a table from a nested JSON source (served locally) |
| Manual Table | Manually creates a table with entries |
| Query MySQL Table | Creates a table via a MySQL query |
| Query WpDb Table | Creates a table via a WordPress DB query |
| SQL Query Table | Creates a table via a direct SQL query |
| WP Post Table | Creates a table from WP posts |
| Woo Table | Creates a WooCommerce table (currently disabled — requires WooCommerce) |
| XML Table | Creates a table from an XML source (served locally) |
