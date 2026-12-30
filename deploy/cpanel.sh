#!/bin/bash
# Pokreće ga cPanel: Git Version Control → Manage → Pull or Deploy → Deploy HEAD Commit.
# Ispis se čuva u ~/farma-deploy.log (izvan web foldera).
set -euo pipefail
umask 022

APP="$(cd "$(dirname "$0")/../farma" && pwd)"
LOG="$HOME/farma-deploy.log"
touch "$LOG" && chmod 600 "$LOG"
exec > "$LOG" 2>&1
trap 'echo "GREŠKA: prekinuto na liniji $LINENO"' ERR

echo "== Deploy $(date)"
cd "$APP"

# Laravel 13 traži PHP 8.3+
PHP=""
for kandidat in /opt/cpanel/ea-php8{3,4,5}/root/usr/bin/php /opt/alt/php8{3,4,5}/usr/bin/php "$(command -v php || true)"; do
    if [ -n "$kandidat" ] && [ -x "$kandidat" ] && "$kandidat" -r 'exit(PHP_SAPI === "cli" && PHP_VERSION_ID >= 80300 ? 0 : 1);' 2>/dev/null; then
        PHP="$kandidat"
        break
    fi
done
if [ -z "$PHP" ]; then
    echo "GREŠKA: nema PHP 8.3 ili novijeg za komandnu liniju"
    exit 1
fi
echo "PHP: $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

# Composer: preuzmi jednom, uz provjeru potpisa
COMPOSER="$HOME/composer.phar"
if [ ! -f "$COMPOSER" ]; then
    SETUP="$(mktemp)"
    "$PHP" -r 'exit(copy("https://getcomposer.org/installer", $argv[1]) ? 0 : 1);' "$SETUP"
    "$PHP" -r '
        $ocekivano = trim((string) file_get_contents("https://composer.github.io/installer.sig"));
        exit($ocekivano !== "" && hash_equals($ocekivano, hash_file("sha384", $argv[1])) ? 0 : 1);
    ' "$SETUP"
    "$PHP" "$SETUP" --install-dir="$HOME" --filename=composer.phar
    rm -f "$SETUP"
fi
"$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress

if [ ! -f .env ]; then
    echo "STOP: nema farma/.env. Napravite ga pa ponovite deploy."
    exit 1
fi
chmod 600 .env
if grep -qE '^APP_KEY=[[:space:]]*$' .env; then
    "$PHP" artisan key:generate --force
fi

"$PHP" artisan config:clear
# Tabele poput ovca_new ne prave migracije, pa baza prvo mora biti uvezena.
if ! "$PHP" artisan migrate:status; then
    echo "STOP: baza nije dostupna ili nije uvezena. Migracije nisu pokrenute."
    exit 1
fi
"$PHP" artisan migrate --force
"$PHP" artisan optimize:clear
"$PHP" artisan config:cache
"$PHP" artisan view:cache
# Namjerno bez route:cache.

echo "== GOTOVO $(date)"
