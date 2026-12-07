#!/bin/bash
set -euo pipefail

# Build the distributable wpDataTables ZIPs.
#
# Usage (Jenkins, unchanged):
#   WORKSPACE=/path/to/workspace GIT_TOKEN=ghp_... ./wpdatatables/build.sh
#
# Expects WORKSPACE/wpdatatables/ and DESTROYS that tree: it installs dependencies into it,
# rewrites constants, deletes build-time files and then rsyncs the pruned result into each
# variant. Callers that need the checkout afterwards must build a copy.
#
# WDT_BUILD_ENV=production (default) points the plugin at the production store and BI gate.
# WDT_BUILD_ENV=staging leaves both on their staging hosts — used by .github/workflows/e2e.yml so
# nightly runs never touch production licensing or telemetry. WDT_STORE_URL is an unguarded
# define(), so unlike MELOGRANO_BI_GATE_URL it cannot be overridden from wp-config.php; the only
# place to make that choice is here.
#
# Layout-aware: master (>= 8.0) has backend/ (PHP-DI + Strauss) and backend/tiers/*, from which
# four tier ZIPs are cut. The 7.x line has neither and produces a single wpdatatables.zip.

WORKSPACE="${WORKSPACE:-$(pwd)}"
ORIG_DIR="${WORKSPACE}/wpdatatables"
WDT_BUILD_ENV="${WDT_BUILD_ENV:-production}"

if [[ ! -d "$ORIG_DIR" ]]; then
  echo "wpdatatables not found in $WORKSPACE"
  exit 1
fi

case "$WDT_BUILD_ENV" in
  production|staging) ;;
  *) echo "ERROR: WDT_BUILD_ENV must be 'production' or 'staging' (got '$WDT_BUILD_ENV')"; exit 1 ;;
esac

old_zips=( wpdatatables.zip wpdatatables-pro.zip wpdatatables-dev.zip wpdatatables-start.zip )
for z in "${old_zips[@]}"; do
  [ -e "${WORKSPACE}/$z" ] && rm -f "${WORKSPACE}/$z"
done

cd "$ORIG_DIR"

if [[ "$WDT_BUILD_ENV" == "production" ]]; then
  # Production store + BI endpoints
  sed -i s/store-dev/store/g config/config.inc.php
  sed -i s/melograno-bi-gate-staging.tms-products-account.workers.dev/bi.melograno.io/g wpdatatables.php
else
  echo "WDT_BUILD_ENV=staging: keeping store-dev and the staging BI gate"
fi

# Composer needs GitHub auth for private VCS dep (melograno/usage-tracker).
# Prefer HTTPS so it does not fall back to git@github.com (no SSH key on Jenkins).
#
# COMPOSER_AUTH beats any auth.json file regardless of cwd. That matters on GitHub-hosted
# runners, which ship a global ~/.composer/auth.json whose github-oauth entry fails Composer's
# own token-format check and would otherwise be resolved ahead of ours.
if [[ -n "${GIT_TOKEN:-}" ]]; then
  export COMPOSER_AUTH="$(printf '{"github-oauth":{"github.com":"%s"}}' "$GIT_TOKEN")"
elif [[ -f auth.json ]]; then
  echo "GIT_TOKEN unset; using the token in auth.json"
  COMPOSER_AUTH="$(php -r '$d = json_decode(file_get_contents("auth.json"), true); if (empty($d["github-oauth"]["github.com"])) { exit(1); } echo json_encode(["github-oauth" => $d["github-oauth"]]);')"
  export COMPOSER_AUTH
else
  echo "ERROR: GIT_TOKEN is required for composer install (private usage-tracker repo)"
  exit 1
fi
composer config --no-interaction github-protocols https

# Legacy lib/ deps (PhpSpreadsheet, usage-tracker, MCP packages, etc.)
composer install --no-dev
./bin/build-scoped-lib.sh

# Layered backend deps (PHP-DI + Strauss scope-vendor) — required since 7.4 / 8.0.
# Absent on the 7.x line, which has no backend/.
if [[ -d backend ]]; then
  # Strauss rewrites the whole vendor tree and can run past composer's 300s default, which
  # leaves scope-vendor half-prefixed. Run from backend/ rather than via --working-dir: the
  # strauss scripts in backend/composer.json reach out with relative ../strauss-bin/ paths.
  cd backend
  COMPOSER_PROCESS_TIMEOUT=0 composer install --no-dev
  cd ..

  # Verify backend autoloaders were generated
  if [[ ! -f backend/scope-vendor/autoload.php ]] || [[ ! -f backend/vendor/autoload.php ]]; then
    echo "ERROR: backend autoloaders missing after composer install"
    exit 1
  fi
fi

# Remove hidden files
rm -rf .[^.] .??*

# Common cleanup
filesToRemove=(
    composer.json
    composer.lock
    auth.json
    grumphp.yml
    minifyFrontend.php
    phpstan.neon
    ruleset.xml
    scoper.inc.php
    bitbucket-pipelines.yml
    ARCHITECTURE.md
    ai-sql-assistant-plan.md
    localazy.json.example
    skills-lock.json
    docs
    e2e
    Makefile
    backend/composer.json
    backend/composer.lock
    backend/README.md
)
for f in "${filesToRemove[@]}"; do
    rm -rf "$f"
done

# Scoper / Strauss cleanup (build-time only)
rm -f bin/php-scoper.phar bin/build-scoped-lib.sh
rm -f bin/smoke-test-*.php
rm -rf bin/fixtures
rm -rf strauss-bin

# Common Divi cleanup (tier path since 7.4: backend/tiers/starter/...)
DIVI_DIR="backend/tiers/starter/page-builders/divi-wpdt"
if [[ -d "$DIVI_DIR" ]]; then
diviFilesToRemove=(
    "${DIVI_DIR}/package.json"
    "${DIVI_DIR}/package-lock.json"
    "${DIVI_DIR}/.gitignore"
    "${DIVI_DIR}/styles/.gitignore"
    "${DIVI_DIR}/languages/.gitignore"
    "${DIVI_DIR}/README.md"
    "${DIVI_DIR}/node_modules"
    "${DIVI_DIR}/visual-builder/node_modules"
    "${DIVI_DIR}/visual-builder/package.json"
    "${DIVI_DIR}/visual-builder/package-lock.json"
    "${DIVI_DIR}/visual-builder/webpack.config.js"
    "${DIVI_DIR}/visual-builder/src/index.jsx"
    "${DIVI_DIR}/includes/modules/WpDataTable/WpDataTable.jsx"
    "${DIVI_DIR}/includes/modules/WpDataChart/WpDataChart.jsx"
)
for file in "${diviFilesToRemove[@]}"; do
    if [ -e "$file" ]; then
        echo "Removing $file"
        rm -rf "$file"
    else
        echo "File not found: $file"
    fi
done
else
    echo "No ${DIVI_DIR} — skipping Divi cleanup"
fi

cd "$WORKSPACE"

build_variant() {
  local variant="$1"
  local zipname="$2"
  shift 2
  local tmpdir
  tmpdir="$(mktemp -d)"
  echo "Building variant '$variant' in $tmpdir"
  rsync -a "${ORIG_DIR}/" "${tmpdir}/wpdatatables/" || return 1
  (
    cd "${tmpdir}/wpdatatables" || exit 1
    for path in "$@"; do
      # A missing path means the tree was reorganised and paid code would ship.
      if [ ! -e "$path" ]; then
        echo "ERROR: [$variant] path to strip does not exist: $path"
        exit 1
      fi
      rm -rf -- "$path"
    done
  ) || { rm -rf "$tmpdir"; return 1; }
  (
    cd "${tmpdir}" || exit 1
    zip -rq "${WORKSPACE}/${zipname}" wpdatatables
  ) || { rm -rf "$tmpdir"; return 1; }
  rm -rf "$tmpdir"
  echo "Created ${WORKSPACE}/${zipname}"
}

if [[ -d "${ORIG_DIR}/backend/tiers" ]]; then
  build_variant wpdatatables-standard wpdatatables.zip \
      backend/tiers/pro \
      backend/tiers/developer \
      assets/img/feature-preview-notice/starter

  build_variant wpdatatables-dev wpdatatables-dev.zip \
      backend/tiers/pro/folders/assets/js/wpdt-folders.js \
      assets/img/feature-preview-notice

  build_variant wpdatatables-pro wpdatatables-pro.zip \
      backend/tiers/pro/folders/assets/js/wpdt-folders.js \
      backend/tiers/developer \
      assets/img/feature-preview-notice

  build_variant wpdatatables-starter wpdatatables-start.zip \
      backend/tiers/standard \
      backend/tiers/pro \
      backend/tiers/developer
else
  # 7.x line: no tiers to strip, so there is exactly one artifact.
  echo "No backend/tiers — building a single untiered ZIP"
  build_variant wpdatatables wpdatatables.zip
fi

echo "All ZIPs created:"
ls -lh "$WORKSPACE"
