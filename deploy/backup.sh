#!/usr/bin/env bash
# Backup database MySQL + folder unggahan. Dijalankan cron root setiap hari.
# Variabel opsional: APP_DIR, BACKUP_DIR, KEEP_DAYS, RCLONE_REMOTE (mis. "gdrive:tripsummit-backup")
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/tripsummit}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/tripsummit}"
KEEP_DAYS="${KEEP_DAYS:-14}"
STAMP="$(date +%Y%m%d-%H%M%S)"

env_value() {
    # Ambil nilai dari .env tanpa mengeksekusi file tersebut
    grep -E "^$1=" "$APP_DIR/.env" | tail -n1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//"
}

DB_HOST="$(env_value DB_HOST)"
DB_PORT="$(env_value DB_PORT)"
DB_NAME="$(env_value DB_DATABASE)"
DB_USER="$(env_value DB_USERNAME)"
DB_PASS="$(env_value DB_PASSWORD)"

mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"

# Kata sandi lewat file sementara supaya tidak terlihat di daftar proses
CNF="$(mktemp)"
trap 'rm -f "$CNF"' EXIT
printf '[client]\nhost=%s\nport=%s\nuser=%s\npassword=%s\n' "${DB_HOST:-127.0.0.1}" "${DB_PORT:-3306}" "$DB_USER" "$DB_PASS" > "$CNF"
chmod 600 "$CNF"

mysqldump --defaults-extra-file="$CNF" --single-transaction --quick --routines --no-tablespaces "$DB_NAME" \
    | gzip -9 > "$BACKUP_DIR/db-$STAMP.sql.gz"

tar -czf "$BACKUP_DIR/uploads-$STAMP.tar.gz" -C "$APP_DIR/public" uploads

chmod 600 "$BACKUP_DIR"/*-"$STAMP".*
find "$BACKUP_DIR" -type f -name '*.gz' -mtime +"$KEEP_DAYS" -delete

if [ -n "${RCLONE_REMOTE:-}" ] && command -v rclone >/dev/null 2>&1; then
    rclone copy "$BACKUP_DIR" "$RCLONE_REMOTE" --max-age 25h
fi

echo "[$(date '+%F %T')] backup selesai: db-$STAMP.sql.gz, uploads-$STAMP.tar.gz"
