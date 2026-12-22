#!/usr/bin/env bash
# Update aplikasi di hosting dari branch `production` (hasil build GitHub Actions).
# Pakai di Terminal cPanel:   cd ~/pesantren.hervatech.id && ./deploy.sh
# Bila `php` di server bukan PHP 8.3+, jalankan: PHP_BIN=/path/ke/php84 ./deploy.sh
#
# Isinya dibungkus fungsi agar bash membaca seluruh skrip sebelum menjalankannya;
# `git pull` di bawah bisa saja mengganti file ini.

main() {
    set -euo pipefail
    cd "$(dirname "$0")"

    local php="${PHP_BIN:-php}"
    local branch
    branch="$(git rev-parse --abbrev-ref HEAD)"

    if [ "$branch" != "production" ]; then
        echo "Folder ini ada di branch '$branch'. Pindah dulu: git checkout production" >&2
        exit 1
    fi

    if [ ! -f .env ]; then
        echo "File .env belum ada. Salin dari .env.example lalu isi (lihat docs/DEPLOY.md)." >&2
        exit 1
    fi

    echo "==> Mode perawatan"
    "$php" artisan down --retry=15 || true
    # Perintah di-expand sekarang: variabel lokal sudah hilang saat trap EXIT jalan.
    trap "$(printf '%q' "$php") artisan up" EXIT

    echo "==> Ambil versi terbaru"
    git pull --ff-only origin production

    mkdir -p storage/app/public storage/app/private storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

    echo "==> Migrasi dan cache"
    "$php" artisan package:discover --ansi
    "$php" artisan migrate --force
    # Bukan `artisan storage:link`: symlink()/exec() PHP dimatikan di hosting.
    [ -L public/storage ] || ln -s ../storage/app/public public/storage
    "$php" artisan optimize

    echo "==> Selesai: $(git log -1 --format='%h %s')"
}

main "$@"
exit
