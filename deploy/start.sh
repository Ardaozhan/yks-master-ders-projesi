#!/bin/bash
set -euo pipefail
cd /var/www/html
test -d /data
install -d -o mysql -g mysql -m 700 /data/mysql /run/mysqld
install -d -o www-data -g www-data -m 750 /data/storage /data/storage/logs
ln -sfnT /data/storage storage
if [ ! -d /data/mysql/mysql ]; then
  mariadb-install-db --user=mysql --datadir=/data/mysql --skip-test-db
fi
mariadbd --user=mysql --datadir=/data/mysql --skip-networking --innodb-buffer-pool-size=48M --max-connections=24 &
db=$!
trap 'kill -TERM "$db" 2>/dev/null || true; wait "$db" || true' EXIT
for i in {1..60}; do mariadb-admin ping --silent && break; sleep 1; done
mariadb-admin ping
if [ ! -f /data/initialized ]; then
  mariadb -e 'CREATE DATABASE yks_master CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci'
  mariadb --default-character-set=utf8mb4 yks_master < database/schema.sql
  mariadb --default-character-set=utf8mb4 yks_master < database/seed.sql
  mariadb -e "CREATE USER 'www-data'@'localhost' IDENTIFIED VIA unix_socket; GRANT SELECT,INSERT,UPDATE,DELETE ON yks_master.* TO 'www-data'@'localhost'"
  touch /data/initialized
fi
mkdir -p config
cat > config/config.php <<'PHP'
<?php
return ['base_path'=>'','database'=>['host'=>'localhost','port'=>3306,'name'=>'yks_master','user'=>'www-data','password'=>'']];
PHP
sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf
echo "Listen ${PORT:-8080}" > /etc/apache2/ports.conf
sed -i "s/*:80>/*:${PORT:-8080}>/" /etc/apache2/sites-available/000-default.conf
cat >/etc/apache2/conf-enabled/yks.conf <<'CONF'
<Directory /var/www/html/public>
  Options -Indexes +FollowSymLinks
  AllowOverride All
  SetEnvIf X-Forwarded-Proto https HTTPS=on
  php_admin_flag display_errors off
  php_admin_value upload_max_filesize 6M
  php_admin_value post_max_size 8M
</Directory>
CONF
a2enmod rewrite headers
apachectl -t
apachectl -D FOREGROUND &
web=$!
trap 'apachectl -k graceful-stop || true; exit 0' TERM INT
wait -n "$db" "$web" || exit 1
exit 1
