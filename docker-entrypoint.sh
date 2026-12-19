#!/bin/sh
set -eu

image_dir=/var/www/html/images
seed_dir=/opt/mdrrmo-image-seed
port=${PORT:-80}

case "$port" in
    ''|*[!0-9]*)
        echo "PORT must be a number." >&2
        exit 1
        ;;
esac

sed -i -E "s|^Listen [0-9]+$|Listen ${port}|" /etc/apache2/ports.conf
sed -i -E "s|<VirtualHost \\*:[0-9]+>|<VirtualHost *:${port}>|" \
    /etc/apache2/sites-available/000-default.conf

if [ ! -e "$image_dir/logo.png" ]; then
    cp -a "$seed_dir"/. "$image_dir"/
fi

mkdir -p "$image_dir/uploads" "$image_dir/profile_pics" "$image_dir/report_pictures"
chown -R www-data:www-data \
    "$image_dir/uploads" \
    "$image_dir/profile_pics" \
    "$image_dir/report_pictures"

php /var/www/html/php/migrate.php

exec docker-php-entrypoint "$@"
