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

# Composer: koristi cPanelov ako postoji, inače ga preuzmi jednom uz provjeru potpisa.
# Preuzimanje ide preko curl-a jer hosting može isključiti allow_url_fopen u PHP-u.
COMPOSER="$HOME/composer.phar"
if [ ! -f "$COMPOSER" ] && [ -f /opt/cpanel/composer/bin/composer ]; then
    COMPOSER=/opt/cpanel/composer/bin/composer
fi
if [ ! -f "$COMPOSER" ]; then
    echo "Preuzimam Composer"
    SETUP="$(mktemp)"
    curl -fsSL --retry 2 -o "$SETUP" https://getcomposer.org/download/latest-stable/composer.phar
    OCEKIVANO="$(curl -fsSL --retry 2 https://getcomposer.org/download/latest-stable/composer.phar.sha256 | awk '{print $1}')"
    if [ -z "$OCEKIVANO" ] || [ "$OCEKIVANO" != "$(sha256sum "$SETUP" | awk '{print $1}')" ]; then
        rm -f "$SETUP"
        echo "GREŠKA: potpis Composera se ne podudara"
        exit 1
    fi
    mv "$SETUP" "$COMPOSER"
fi
echo "Composer: $COMPOSER"
"$PHP" -d display_errors=stderr -d allow_url_fopen=On -d memory_limit=-1 "$COMPOSER" install \
    --no-dev --optimize-autoloader --no-interaction --no-progress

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
