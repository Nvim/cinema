#!/bin/sh
# Create a dedicated, minimally-privileged MySQL user for mysqld-exporter.
# Runs only on first database initialisation (Docker mysql entrypoint) and
# reads credentials from the environment so no secret is committed to the repo.
# Requires MYSQL_EXPORTER_USER and MYSQL_EXPORTER_PASSWORD to be passed to the
# db service via docker-compose (see .env.example).
set -e

mysql -u root -p"${MYSQL_ROOT_PASSWORD}" <<SQL
CREATE USER IF NOT EXISTS '${MYSQL_EXPORTER_USER}'@'%' IDENTIFIED BY '${MYSQL_EXPORTER_PASSWORD}';
GRANT PROCESS, REPLICATION CLIENT, SELECT ON *.* TO '${MYSQL_EXPORTER_USER}'@'%';
FLUSH PRIVILEGES;
SQL
