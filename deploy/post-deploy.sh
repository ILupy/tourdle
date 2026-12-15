#!/bin/sh
# Finishes a cPanel Git deploy from a cron job: the deploy itself only sees
# PHP 8.2, cron jobs reach PHP 8.4+. Runs only when .cpanel.yml left the
# storage/deploy-pending flag. Output goes to ~/deploy.log.
# cPanel cron (every minute): sh $HOME/tourdle/deploy/post-deploy.sh
APP="$HOME/tourdle"
FLAG="$APP/storage/deploy-pending"
LOG="$HOME/deploy.log"
LOCK="$HOME/.tourdle-deploy.lock"
COMPOSER_PHAR="$HOME/composer.phar"

[ -f "$FLAG" ] || exit 0
mkdir "$LOCK" 2>/dev/null || exit 0
trap 'rmdir "$LOCK"' EXIT

fail() {
    echo "HATA: $1 (kurulum durdu, düzeltip yeniden deploy edin)"
    mv -f "$FLAG" "$APP/storage/deploy-failed"
    exit 1
}

# The first PHP that is 8.4 or newer (same list as tourdle-komut.sh).
PHP=""
for candidate in php /usr/local/bin/php /opt/alt/php85/usr/bin/php /opt/cpanel/ea-php85/root/usr/bin/php /opt/alt/php84/usr/bin/php /opt/cpanel/ea-php84/root/usr/bin/php; do
    if command -v "$candidate" >/dev/null 2>&1 && "$candidate" -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' >/dev/null 2>&1; then
        PHP="$candidate"
        break
    fi
done

{
    echo "----- $(date '+%F %T') cron kurulumu, commit $(cat "$FLAG")"
    [ -n "$PHP" ] || fail "PHP 8.4 veya üstü bulunamadı"
    echo "php=$PHP $("$PHP" -r 'echo PHP_VERSION;')"

    if [ ! -s "$COMPOSER_PHAR" ]; then
        "$PHP" -r "copy('https://getcomposer.org/download/latest-stable/composer.phar', '$COMPOSER_PHAR');" || fail "composer.phar indirilemedi"
    fi

    cd "$APP" || fail "$APP bulunamadı"
    "$PHP" "$COMPOSER_PHAR" install --no-dev --optimize-autoloader --no-interaction || fail "composer install"
    "$PHP" artisan migrate --force || fail "migrate"
    "$PHP" artisan optimize || fail "optimize"

    rm -f "$FLAG" "$APP/storage/deploy-failed"
    echo "----- bitti, site güncel"
} >> "$LOG" 2>&1
