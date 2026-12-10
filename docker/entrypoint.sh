#!/bin/sh
# osTicket dev entrypoint: prepares ost-config.php and, on first boot,
# runs the web installer automatically against the bundled MySQL.
set -e

CONFIG=/var/www/html/include/ost-config.php

if [ ! -f "$CONFIG" ]; then
    cp /var/www/html/include/ost-sampleconfig.php "$CONFIG"
fi
chmod 0666 "$CONFIG"

if [ "${OSTICKET_AUTO_INSTALL:-1}" = "1" ] && ! grep -qi "define('OSTINSTALLED',TRUE)" "$CONFIG"; then
    install_lang=${OSTICKET_LANG:-en_US}
    if [ "$install_lang" != "en_US" ] && [ ! -f "/var/www/html/include/i18n/$install_lang.phar" ]; then
        echo "[osticket] language pack $install_lang is missing; installing in en_US"
        install_lang=en_US
    fi
    (
        echo "[osticket] waiting for Apache and MySQL…"
        for i in $(seq 1 90); do
            if curl -fs -o /dev/null http://127.0.0.1/setup/install.php \
               && php -r 'exit(@mysqli_connect(getenv("DB_HOST"),getenv("DB_USER"),getenv("DB_PASS"),getenv("DB_NAME")) ? 0 : 1);'; then
                break
            fi
            sleep 2
        done
        echo "[osticket] running installer…"
        curl -fs -o /dev/null -c /tmp/ost.jar -b /tmp/ost.jar \
            --data-urlencode "s=install" \
            --data-urlencode "helpdesk_url=${HELPDESK_URL}" \
            --data-urlencode "name=${HELPDESK_NAME}" \
            --data-urlencode "email=${HELPDESK_EMAIL}" \
            --data-urlencode "lang_id=$install_lang" \
            --data-urlencode "fname=${ADMIN_FIRSTNAME}" \
            --data-urlencode "lname=${ADMIN_LASTNAME}" \
            --data-urlencode "admin_email=${ADMIN_EMAIL}" \
            --data-urlencode "username=${ADMIN_USERNAME}" \
            --data-urlencode "passwd=${ADMIN_PASSWORD}" \
            --data-urlencode "passwd2=${ADMIN_PASSWORD}" \
            --data-urlencode "prefix=${DB_PREFIX:-ost_}" \
            --data-urlencode "dbhost=${DB_HOST}" \
            --data-urlencode "dbname=${DB_NAME}" \
            --data-urlencode "dbuser=${DB_USER}" \
            --data-urlencode "dbpass=${DB_PASS}" \
            --data-urlencode "timezone=UTC" \
            http://127.0.0.1/setup/install.php || true
        if grep -qi "define('OSTINSTALLED',TRUE)" "$CONFIG"; then
            echo "[osticket] installed: ${HELPDESK_URL}  (staff: ${HELPDESK_URL}scp/ — ${ADMIN_USERNAME})"
        else
            echo "[osticket] auto-install failed — finish it at ${HELPDESK_URL}setup/"
        fi
    ) &
fi

exec docker-php-entrypoint "$@"
