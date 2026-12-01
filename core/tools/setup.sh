#!/usr/bin/env bash
# Otomasi setup environment: import skema, opsional isi data dummy & hitung ranking.
#
# Pemakaian:
#   bash core/tools/setup.sh                          # import skema saja
#   SEED_SISWA=1000 bash core/tools/setup.sh          # import + 1000 siswa + hitung
#   SEED_SISWA=1000 RESET=1 bash core/tools/setup.sh  # hapus data lama lalu seed ulang
#
# Environment: DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME (sama seperti koneksi.php)
set -euo pipefail

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
DB_HOST="${DB_HOST:-localhost}"
DB_PORT="${DB_PORT:-3306}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-}"
DB_NAME="${DB_NAME:-db_snbp}"
SEED_SISWA="${SEED_SISWA:-0}"
MYSQL_BIN="${MYSQL_BIN:-mariadb}"

if ! command -v "$MYSQL_BIN" >/dev/null 2>&1; then
    MYSQL_BIN=mysql
fi

MYSQL=("$MYSQL_BIN" --protocol=tcp -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER")
if [[ -n "$DB_PASS" ]]; then
    MYSQL+=("-p$DB_PASS")
fi

echo "== Import skema ke database '$DB_NAME' =="
sed "s/\bdb_snbp\b/$DB_NAME/g" "$PROJECT_ROOT/database/db_snbp.sql" | "${MYSQL[@]}"

export DB_HOST DB_PORT DB_USER DB_PASS DB_NAME

if [[ "$SEED_SISWA" != "0" ]]; then
    opsi=(--siswa="$SEED_SISWA" --seed="${SEED_ACAK:-42}")
    if [[ "${RESET:-0}" == "1" ]]; then
        opsi+=(--reset)
    fi
    echo "== Mengisi $SEED_SISWA siswa dummy =="
    php "$PROJECT_ROOT/core/tools/seeder.php" "${opsi[@]}"

    if [[ "${HITUNG:-1}" == "1" ]]; then
        echo "== Menghitung ranking =="
        php "$PROJECT_ROOT/core/tools/hitung.php" --batas="${BATAS:-75}"
    fi
fi

echo "Selesai. Jalankan: php -S 127.0.0.1:8000 (dari direktori $PROJECT_ROOT)"
