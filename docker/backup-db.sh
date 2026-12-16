#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-/var/backups/simo-alfaoptik}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
FILENAME="simo_db_${TIMESTAMP}.sql.gz"

mkdir -p "$BACKUP_DIR"

docker exec simo_db mysqldump -u "${DB_USERNAME:-simo}" -p"${DB_PASSWORD:-simo_secret}" "${DB_DATABASE:-simo_alfaoptik}" | gzip > "${BACKUP_DIR}/${FILENAME}"

# Simpan backup 14 hari terakhir
find "$BACKUP_DIR" -name "simo_db_*.sql.gz" -type f -mtime +14 -delete

echo "[$(date)] Backup selesai: ${BACKUP_DIR}/${FILENAME}"
