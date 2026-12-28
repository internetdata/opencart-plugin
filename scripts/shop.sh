#!/bin/bash

# Inside e2e.sh's container: a fresh shop on a database of its own, the API's stand-in, then shop.php.

set -euo pipefail

mkdir -p /run/mysqld && chown mysql /run/mysqld
mariadbd-safe --user=mysql > /tmp/db.log 2>&1 &
until mariadb-admin ping > /dev/null 2>&1 ; do sleep 0.3 ; done
mariadb -e "CREATE DATABASE shop; ALTER USER root@localhost IDENTIFIED BY 'shop'; FLUSH PRIVILEGES"
rm -rf /var/www/html && mkdir /tmp/oc && unzip -q /tmp/opencart.zip -d /tmp/oc
mv "$(dirname "$(find /tmp/oc -name config-dist.php -not -path '*/admin/*' | head -1)")" /var/www/html
cd /var/www/html
cp config-dist.php config.php
cp admin/config-dist.php admin/config.php
php install/cli_install.php install --username admin --password admin-pass-1 --email shop@example.com --http_server http://localhost/ --language en-gb \
    --db_driver mysqli --db_hostname 127.0.0.1 --db_username root --db_password shop --db_database shop --db_port 3306 --db_prefix oc_ > /tmp/install.log ||
    { cat /tmp/install.log >&2; exit 1; }
rm -rf install
storage="$(php -r 'require "config.php"; echo DIR_STORAGE;')"
ln -sfn "$storage" /var/www/storage
cp /dist/internetdata.ocmod.zip "${storage}marketplace/"
chown -R www-data:www-data /var/www "$storage"
php -S 127.0.0.1:8081 /scripts/stand-in.php > /tmp/api.log 2>&1 &
touch /tmp/asked && chmod 666 /tmp/asked
apache2ctl start > /dev/null 2>&1
for _ in $(seq 40) ; do curl -fsS -m 5 -o /dev/null http://localhost/admin/ 2> /dev/null && break ; sleep 0.3 ; done
php /scripts/shop.php
