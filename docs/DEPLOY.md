# Deploy ke hosting Rumahweb (cPanel)

Hosting Rumahweb tidak menyediakan `composer` (fungsi `proc_open` dimatikan) maupun `npm`, dan SSH dari luar dibatasi. Karena itu aplikasi **di-build di GitHub Actions**, sedangkan server cukup mengambil hasilnya dengan `git pull`.

```
push ke main ─► GitHub Actions: lint, tipe, tes
                 └─► composer install --no-dev + npm run build
                      └─► push hasil jadi ke branch `production`
                                         │
Terminal cPanel: ./deploy.sh ◄───────────┘  (git pull + migrate + optimize)
```

- Branch `main` berisi kode sumber.
- Branch `production` berisi kode yang sama ditambah `vendor/` dan `public/build/`. Branch ini dibuat otomatis, **jangan diedit manual**.
- File `.env`, isi `storage/` (foto santri, logo, bukti transfer, log), dan symlink `public/storage` di server tidak pernah disentuh oleh `git pull`.

---

## Persiapan satu kali

### 1. Versi PHP

Buka **cPanel › Select PHP Version**:

- Pilih **PHP 8.4** (minimal 8.3).
- Aktifkan ekstensi `pdo_mysql`, `mbstring`, `bcmath`, `intl`, `fileinfo`, `gd`, `zip`, `curl`, dan `openssl`.

Cek di **cPanel › Terminal** dengan `php -v`. Kalau yang muncul bukan 8.3+, jalankan skrip deploy dengan `PHP_BIN=/opt/alt/php84/usr/bin/php ./deploy.sh` (sesuaikan path-nya).

### 2. Database

Di **cPanel › MySQL Databases**:

1. Buat database dan user.
2. Beri user tersebut **ALL PRIVILEGES** pada database itu.
3. Catat nama database, user, dan password-nya.

### 3. Ambil aplikasi dari GitHub

Pastikan workflow **Actions › deploy** sudah pernah sukses, sehingga branch `production` sudah ada. Lalu di **cPanel › Terminal**:

```bash
cd ~
git clone -b production https://github.com/fahrulakbar16/pesantren-app.git pesantren.hervatech.id
cd pesantren.hervatech.id
```

Kalau folder itu sudah berisi hasil clone branch `main`, pindahkan ke branch `production`:

```bash
cd ~/pesantren.hervatech.id
rm -rf vendor composer.phar          # sisa percobaan composer, bila ada
git fetch origin production
git checkout -B production origin/production
```

### 4. Buat `.env`

```bash
cp .env.example .env
nano .env
```

Ubah bagian berikut:

```dotenv
APP_NAME="SIM Pesantren"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pesantren.hervatech.id
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=password_database

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local

MAIL_MAILER=log
```

Lalu buat kunci aplikasi (sekali saja, jangan diulang setelah ada data):

```bash
php artisan key:generate
```

> `QUEUE_CONNECTION=sync` dipakai karena shared hosting tidak menjalankan _queue worker_.

### 5. Arahkan domain ke folder `public`

Buka **cPanel › Domains**, lalu ubah _Document Root_ `pesantren.hervatech.id` menjadi `pesantren.hervatech.id/public`.

Ini penting: kalau document root mengarah ke folder utama aplikasi, file seperti `.env` bisa dibuka orang lewat browser.

### 6. Deploy pertama

```bash
cd ~/pesantren.hervatech.id
./deploy.sh
```

Lalu buat akun superadmin pertama (pendaftaran publik dimatikan):

```bash
php artisan tinker --execute '
$u = App\Models\User::forceCreate([
    "name" => "Admin Pondok",
    "username" => "superadmin",
    "email" => "admin@hervatech.id",
    "password" => bcrypt("GANTI-PASSWORD-INI"),
    "role" => "superadmin",
    "email_verified_at" => now(),
]);
echo "Superadmin dibuat: ".$u->username;'
```

1. Login, lalu segera ganti password di **Pengaturan › Keamanan**.
2. Isi **Pengaturan › Profil pondok**, termasuk rekening untuk top up uang saku.

> **Situs demo:** `fakerphp/faker` sengaja dipasang sebagai dependensi produksi agar data contoh bisa dibuat dengan `php artisan migrate:fresh --seed --force` (menghapus semua data lalu mengisi santri, ustadz, wali, dan akun demo ber-password `password`).
>
> Untuk pondok sungguhan, **jangan** menjalankan seeder, dan pindahkan kembali `fakerphp/faker` ke `require-dev` di `composer.json`.

---

## Update rutin

1. Push atau merge ke `main`.
2. Tunggu workflow **Actions › deploy** selesai (centang hijau).
3. Di **cPanel › Terminal**:

    ```bash
    cd ~/pesantren.hervatech.id && ./deploy.sh
    ```

`deploy.sh` akan mengaktifkan mode perawatan, menjalankan `git pull`, `php artisan migrate --force`, symlink `public/storage` (bila belum ada), dan `php artisan optimize`, lalu menonaktifkan mode perawatan lagi.

> `--force` pada `migrate` hanya melewati pertanyaan "yakin menjalankan di production?". Perintah ini tidak menghapus data.

---

## Kalau ada masalah

| Gejala                                              | Kemungkinan penyebab                                                                                      |
| --------------------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| Workflow gagal di job `ci`                          | Ada tes/lint yang gagal; buka log di tab Actions                                                          |
| `git pull` menolak (_not possible to fast-forward_) | Ada file yang diubah langsung di server; jalankan `git status`, lalu `git reset --hard origin/production` |
| `Folder ini ada di branch 'main'`                   | Ikuti langkah 3 untuk pindah ke branch `production`                                                       |
| Error versi PHP                                     | Atur PHP 8.4 di Select PHP Version atau jalankan dengan `PHP_BIN=...`                                     |
| Situs tertahan di "Sedang perawatan"                | Jalankan `php artisan up` di folder aplikasi                                                              |
| Error 500                                           | Lihat `storage/logs/laravel-*.log`, periksa `.env` (APP_KEY, DB\_\*)                                      |
| Tampilan tanpa CSS                                  | Document root belum ke folder `public`, atau `APP_URL` salah                                              |
