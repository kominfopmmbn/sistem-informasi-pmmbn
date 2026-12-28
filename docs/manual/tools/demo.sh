#!/usr/bin/env bash
# Instance demo untuk screenshot manual book: database MySQL `pmmbn_manual` dan storage sendiri,
# terpisah dari database `pmmbn` dan folder storage/ aplikasi.
# Pemakaian: docs/manual/tools/demo.sh reset | serve | shots [pendaftaran|admin|all]
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../../.." && pwd)"
DEMO="$ROOT/docs/manual/.demo"
EXPECTED_DB=pmmbn_manual
cd "$ROOT"

export APP_ENV=local APP_URL=http://127.0.0.1:8123
export DB_CONNECTION=mysql DB_DATABASE="$EXPECTED_DB"
export LARAVEL_STORAGE_PATH="$DEMO/storage"
export MAIL_MAILER=log LOG_CHANNEL=single QUEUE_CONNECTION=sync SESSION_DRIVER=file CACHE_STORE=file
export ADMIN_EMAIL=admin@contoh.test ADMIN_PASSWORD='ManualDemo2026!' ADMIN_NAME='Admin Demo'

# Pastikan Laravel benar-benar memakai database demo, bukan nilai dari .env.
guard() {
    local db
    db="$(php artisan tinker --execute='echo DB::connection()->getDatabaseName();' | tail -n 1)"
    if [ "$db" != "$EXPECTED_DB" ]; then
        echo "BERHENTI: Laravel memakai database '$db', bukan '$EXPECTED_DB'." >&2
        exit 1
    fi
}

case "${1:-}" in
    reset)
        rm -rf "$DEMO"
        mkdir -p "$DEMO"/storage/{app/private,app/public,framework/{cache/data,sessions,views},logs}
        guard
        php artisan migrate --force            # membuat database bila belum ada
        php artisan migrate:fresh --seed --force
        ;;
    serve)
        guard
        cd "$ROOT/public"   # server.php Laravel memakai getcwd() sebagai folder public
        exec php -S 127.0.0.1:8123 "$ROOT/docs/manual/tools/router.php"
        ;;
    shots)
        # Nyalakan server sementara, ambil screenshot (pendaftaran|admin|all), lalu matikan server.
        guard
        if curl -s -o /dev/null http://127.0.0.1:8123/; then
            echo "Port 8123 sudah dipakai aplikasi lain. Matikan dulu, supaya screenshot tidak diambil dari aplikasi yang salah." >&2
            exit 1
        fi
        (cd "$ROOT/public" && exec php -S 127.0.0.1:8123 "$ROOT/docs/manual/tools/router.php" > "$DEMO/serve.log" 2>&1) &
        SERVER_PID=$!
        trap 'kill $SERVER_PID 2>/dev/null' EXIT
        until curl -s -o /dev/null http://127.0.0.1:8123/; do
            kill -0 $SERVER_PID 2>/dev/null || { echo "Server demo gagal jalan, lihat $DEMO/serve.log (sudah menjalankan 'reset'?)." >&2; exit 1; }
            sleep 0.5
        done
        (cd "$ROOT/docs/manual/tools" && node screenshots.mjs "${2:-all}")
        ;;
    *)
        echo "Pemakaian: $0 reset|serve|shots [pendaftaran|admin|all]" >&2
        exit 1
        ;;
esac
