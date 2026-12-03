#!/usr/bin/env bash
# Build the zip you give to a buyer.
#
#   LICENSE_SERVER_URL=https://license.yourdomain.com \
#   LICENSE_PUBLIC_KEY=<from `php artisan license:keygen --show` in the License Manager> \
#   BUILD_ID=<the client's Build ID from their license page in the License Manager> \
#   IONCUBE_ENCODER=/path/to/ioncube_encoder \
#   scripts/build-release.sh
#
# What it does:
#   1. copies the project without .env, .git, node_modules, tests, databases or logs
#   2. writes your License Manager URL and public key into app/Licensing/LicenseAuthority.php
#      and switches it to RELEASE mode (no unlicensed use, even on localhost)
#   3. installs production Composer packages and the built CSS/JS
#   4. encodes app/ with ionCube, if IONCUBE_ENCODER is set
#   5. checks that the build boots, then writes dist/delix-<version>.zip
#
# BUILD_ID stamps the buyer's ID into their copy, in several places. Their site reports it with
# every check-in, so if their zip leaks and runs elsewhere the License Manager shows a "leak" naming
# them. Without BUILD_ID the zip is GENERIC: it works, but a leak can't be traced. Each build is
# listed in dist/builds.csv.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DIST="$ROOT/dist"
BUILD="$(mktemp -d)/delix"
red() { printf '\033[31m%s\033[0m\n' "$*"; }
yellow() { printf '\033[33m%s\033[0m\n' "$*"; }
green() { printf '\033[32m%s\033[0m\n' "$*"; }

: "${LICENSE_SERVER_URL:?Set LICENSE_SERVER_URL to your License Manager, e.g. https://license.yourdomain.com}"
: "${LICENSE_PUBLIC_KEY:?Set LICENSE_PUBLIC_KEY (run: php artisan license:keygen --show in the License Manager)}"

if [[ "$LICENSE_SERVER_URL" != https://* && "${ALLOW_HTTP:-0}" != 1 ]]; then
    red "LICENSE_SERVER_URL must use https:// (set ALLOW_HTTP=1 only for a local test build)."; exit 1
fi
LICENSE_SERVER_URL="${LICENSE_SERVER_URL%/}"
if ! php -r 'exit(strlen((string) base64_decode($argv[1], true)) === 32 ? 0 : 1);' "$LICENSE_PUBLIC_KEY"; then
    red "LICENSE_PUBLIC_KEY is not a base64 Ed25519 public key (32 bytes)."; exit 1
fi

BUILD_ID="$(printf '%s' "${BUILD_ID:-}" | tr '[:lower:]' '[:upper:]' | tr -d '[:space:]')"
if [[ -z "$BUILD_ID" ]]; then
    yellow "No BUILD_ID: building a GENERIC zip that can't be traced to a buyer."
    BUILD_ID=GENERIC
elif [[ ! "$BUILD_ID" =~ ^[0-9A-F]{12}$ ]]; then
    red "BUILD_ID must be the 12-character Build ID shown on the client's license page."; exit 1
fi

VERSION="$(php -r 'preg_match("/VERSION = .([0-9A-Za-z.\-]+)./", file_get_contents($argv[1]), $m); echo $m[1] ?? "dev";' "$ROOT/app/Licensing/Licensing.php")"
echo "Building Delix $VERSION (build $BUILD_ID) → $BUILD"

# 1. Frontend assets (built in the source tree, copied below)
( cd "$ROOT" && npm run build >/dev/null )

# 2. Copy
mkdir -p "$BUILD"
rsync -a "$ROOT/" "$BUILD/" \
    --exclude='.git' --exclude='.github' --exclude='.claude' --exclude='.idea' --exclude='.vscode' \
    --exclude='node_modules' --exclude='vendor' --exclude='tests' --exclude='dist' --exclude='scripts' \
    --exclude='.env' --exclude='.env.*' --exclude='phpunit.xml' --exclude='.phpunit*' \
    --exclude='CLAUDE.md' --exclude='AGENTS.md' --exclude='PROJECT_STATUS.md' \
    --exclude='database/*.sqlite*' --exclude='public/hot' --exclude='public/storage' \
    --exclude='storage/logs/*.log' --exclude='storage/framework/cache/data/*' \
    --exclude='storage/framework/sessions/*' --exclude='storage/framework/views/*.php' \
    --exclude='storage/app/private/*' --exclude='storage/app/public/*' --exclude='.DS_Store'
mkdir -p "$BUILD/storage/app/private" "$BUILD/storage/app/public" "$BUILD/storage/framework/"{cache/data,sessions,views} "$BUILD/storage/logs"

# 3. License authority
AUTH="$BUILD/app/Licensing/LicenseAuthority.php"
php -r '
    [$f, $url, $key] = [$argv[1], $argv[2], $argv[3]];
    $s = file_get_contents($f);
    $s = preg_replace("/SERVER_URL = .*?;/", "SERVER_URL = ".var_export($url, true).";", $s, 1, $a);
    $s = preg_replace("/PUBLIC_KEY = .*?;/", "PUBLIC_KEY = ".var_export($key, true).";", $s, 1, $b);
    $s = preg_replace("/RELEASE = false;/", "RELEASE = true;", $s, 1, $c);
    if ($a + $b + $c !== 3) { fwrite(STDERR, "Could not update LicenseAuthority.php\n"); exit(1); }
    file_put_contents($f, $s);
' "$AUTH" "$LICENSE_SERVER_URL" "$LICENSE_PUBLIC_KEY"
grep -q "RELEASE = true;" "$AUTH" || { red "LicenseAuthority was not switched to release mode."; exit 1; }

# 3b. Buyer build ID, in three places (code, config, asset manifest)
php -r '
    [$root, $id] = [$argv[1], $argv[2]];
    $edit = function ($file, $pattern, $replacement) {
        $s = preg_replace($pattern, $replacement, file_get_contents($file), 1, $n);
        if ($n !== 1) { fwrite(STDERR, "Could not stamp $file\n"); exit(1); }
        file_put_contents($file, $s);
    };
    $edit("$root/app/Licensing/Licensing.php", "/BUILD = .DEV.;/", "BUILD = \x27$id\x27;");
    $edit("$root/config/app.php", "/.asset_revision. => .DEV.,/", "\x27asset_revision\x27 => \x27$id\x27,");
    $m = "$root/public/build/manifest.json";
    $json = json_decode(file_get_contents($m), true);
    $json["_r"] = ["file" => "assets/r-".strtolower($id).".css", "src" => "_r"];
    file_put_contents($m, json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
' "$BUILD" "$BUILD_ID"

# 4. Buyer .env template (file sessions/cache so /install works before the database exists)
cat > "$BUILD/.env.example" <<'ENV'
APP_NAME=Delix
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://your-domain.com

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=daily
LOG_LEVEL=warning

# MySQL database from your hosting panel.
# (SQLite instead: set DB_CONNECTION=sqlite and delete the five DB_ lines below.)
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

CACHE_STORE=file
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
BROADCAST_CONNECTION=log

# Email is configured inside Delix (Admin → Email / SMTP); this is only the fallback.
MAIL_MAILER=log
MAIL_FROM_ADDRESS="noreply@your-domain.com"
MAIL_FROM_NAME="${APP_NAME}"
ENV

# 5. Production dependencies
( cd "$BUILD" && composer install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet )

# 6. Encode
if [[ -n "${IONCUBE_ENCODER:-}" ]]; then
    echo "Encoding app/ with ionCube…"
    "$IONCUBE_ENCODER" ${IONCUBE_OPTIONS:-} "$BUILD/app" -o "$BUILD/app.encoded"
    rm -rf "$BUILD/app" && mv "$BUILD/app.encoded" "$BUILD/app"
    ENCODED=1
else
    echo
    red   "################################################################################"
    red   "#  NOT ENCODED: IONCUBE_ENCODER is not set.                                    #"
    red   "#  The buyer can read and edit the license checks in app/. Only use this build  #"
    red   "#  for testing, or set IONCUBE_ENCODER to your ionCube Encoder binary.          #"
    red   "################################################################################"
    echo
    ENCODED=0
fi

# 7. Smoke test: the build boots and its license key is the one you gave
(
    cd "$BUILD"
    cp .env.example .env
    sed -i.bak -E -e 's/^DB_CONNECTION=mysql/DB_CONNECTION=sqlite/' -e '/^DB_(HOST|PORT|DATABASE|USERNAME|PASSWORD)=/d' .env && rm -f .env.bak
    php artisan key:generate --force --quiet
    php artisan route:list --path=install >/dev/null
    php artisan tinker --execute 'echo App\Licensing\LicenseAuthority::RELEASE ? "release" : "dev";' | grep -q release
    php artisan tinker --execute 'echo App\Licensing\Licensing::BUILD;' | grep -q "$BUILD_ID"
    rm -f .env
    rm -rf storage/framework/views/*.php storage/framework/cache/data/* storage/logs/*.log
)

# 8. Zip
mkdir -p "$DIST"
SUFFIX=$([[ $ENCODED == 1 ]] && echo "" || echo "-UNENCODED")
ZIP="$DIST/delix-$VERSION-$BUILD_ID$SUFFIX.zip"
rm -f "$ZIP"
( cd "$(dirname "$BUILD")" && zip -qr "$ZIP" delix -x 'delix/.DS_Store' )
rm -rf "$(dirname "$BUILD")"

# Build ledger (keep it: it ties each zip to its buyer)
[[ -f "$DIST/builds.csv" ]] || echo "date,version,build_id,label,encoded,zip,sha256" > "$DIST/builds.csv"
echo "$(date -u +%Y-%m-%dT%H:%M:%SZ),$VERSION,$BUILD_ID,\"${BUYER_LABEL:-}\",$ENCODED,$(basename "$ZIP"),$(shasum -a 256 "$ZIP" | cut -d' ' -f1)" >> "$DIST/builds.csv"

green "Built $ZIP ($(du -h "$ZIP" | cut -f1))"
echo  "License server: $LICENSE_SERVER_URL"
echo  "Build ID:       $BUILD_ID (logged in dist/builds.csv)"
[[ $ENCODED == 1 ]] || yellow "Remember: this build is not encoded."
