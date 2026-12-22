# Deploy otomatis ke hosting Rumahweb (GitHub Actions)

Setiap ada push atau merge ke branch `main`, workflow `.github/workflows/deploy.yml` akan:

1. Menjalankan semua pengecekan (lint, tipe, tes). Kalau ada yang gagal, deploy dibatalkan.
2. Mem-build aset frontend dan memasang dependensi PHP produksi.
3. Mengaktifkan mode perawatan (`artisan down`), lalu mengirim file ke hosting lewat SSH (`rsync`).
4. Menjalankan `php artisan migrate --force`, membuat `storage:link` bila belum ada, dan `php artisan optimize`.
5. Menonaktifkan mode perawatan (`artisan up`).

File `.env`, folder `storage/` (foto santri, logo, bukti transfer, log), dan symlink `public/storage` di server **tidak pernah ditimpa**.

> `--force` pada `migrate` hanya melewati pertanyaan konfirmasi "yakin menjalankan di production?", yang tidak bisa dijawab dari GitHub. Perintah ini tidak menghapus data.

---

## Persiapan satu kali di cPanel

### 1. Versi PHP

Buka **cPanel › Select PHP Version**:

- Pilih **PHP 8.4** (minimal 8.3).
- Aktifkan ekstensi `pdo_mysql`, `mbstring`, `bcmath`, `intl`, `fileinfo`, `gd`, `zip`, `curl`, dan `openssl`.

### 2. Database

Di **cPanel › MySQL Databases**:

1. Buat database dan user.
2. Beri user tersebut **ALL PRIVILEGES** pada database itu.
3. Catat nama database, user, dan password-nya.

### 3. Kunci SSH khusus deploy

Jalankan di komputer Anda (jangan pakai kunci SSH pribadi Anda):

```bash
ssh-keygen -t ed25519 -f ~/.ssh/pesantren_deploy -C "github-deploy" -N ""
```

Lalu buka **cPanel › SSH Access › Manage SSH Keys › Import Key**:

1. Tempel isi `~/.ssh/pesantren_deploy.pub`.
2. Klik **Manage › Authorize**.

Ambil _fingerprint_ server untuk secret `SSH_KNOWN_HOSTS`. Host dan port SSH tertera di cPanel/email Rumahweb:

```bash
ssh-keyscan -p PORT_SSH NAMA_HOST
```

### 4. Folder aplikasi dan `.env`

Simpan aplikasi **di luar** `public_html`, misalnya `/home/USERNAME/pesantren-app`.

Lewat **cPanel › Terminal** (atau SSH):

```bash
mkdir -p ~/pesantren-app
nano ~/pesantren-app/.env
```

Isi minimal `.env` produksi:

```dotenv
APP_NAME="SIM Pesantren"
APP_ENV=production
APP_KEY=            # isi dengan hasil: php artisan key:generate --show (dijalankan di komputer Anda)
APP_DEBUG=false
APP_URL=https://domain-anda.com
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

> `QUEUE_CONNECTION=sync` dipakai karena shared hosting tidak menjalankan _queue worker_.

### 5. Arahkan domain ke folder `public`

Document root domain harus mengarah ke `/home/USERNAME/pesantren-app/public`.

- **Addon domain / subdomain:** buka **cPanel › Domains**, ubah _Document Root_ menjadi `pesantren-app/public`.
- **Domain utama** (document root terkunci di `public_html`): ganti `public_html` dengan symlink.

    ```bash
    mv ~/public_html ~/public_html.bak
    ln -s ~/pesantren-app/public ~/public_html
    ```

---

## Secrets di GitHub

Buka repo **Settings › Environments › New environment**:

1. Beri nama `production`.
2. Tambahkan secrets berikut (bisa juga di **Settings › Secrets and variables › Actions**).

| Secret            | Contoh                           | Keterangan                                     |
| ----------------- | -------------------------------- | ---------------------------------------------- |
| `SSH_HOST`        | `namaserver.rumahweb.com`        | Host SSH dari cPanel/email Rumahweb            |
| `SSH_PORT`        | `22`                             | Port SSH (bila kosong dipakai 22)              |
| `SSH_USER`        | `usercpanel`                     | Username cPanel                                |
| `SSH_PRIVATE_KEY` | isi `~/.ssh/pesantren_deploy`    | Kunci **privat** deploy (seluruh isi file)     |
| `SSH_KNOWN_HOSTS` | hasil `ssh-keyscan`              | Mencegah serangan _man-in-the-middle_          |
| `DEPLOY_PATH`     | `/home/usercpanel/pesantren-app` | Folder aplikasi di server (tanpa `/` di akhir) |

Kalau perintah `php` di server bukan PHP 8.4, tambahkan **variable** (bukan secret) `PHP_BIN`, misalnya `/opt/cpanel/ea-php84/root/usr/bin/php` atau `/usr/local/bin/php84`. Cek dengan `php -v` di Terminal cPanel.

---

## Deploy pertama

1. Merge branch ke `main` atau push ke `main`.
2. Pantau di tab **Actions › deploy**.
3. Setelah sukses, buat akun superadmin pertama lewat Terminal cPanel (pendaftaran publik dimatikan):

    ```bash
    cd ~/pesantren-app
    php artisan tinker --execute '
    $u = App\Models\User::forceCreate([
        "name" => "Admin Pondok",
        "username" => "superadmin",
        "email" => "admin@domain-anda.com",
        "password" => bcrypt("GANTI-PASSWORD-INI"),
        "role" => "superadmin",
        "email_verified_at" => now(),
    ]);
    echo "Superadmin dibuat: ".$u->username;'
    ```

4. Login, lalu segera ganti password di **Pengaturan › Keamanan**.
5. Isi **Pengaturan › Profil pondok**, termasuk rekening untuk top up uang saku.

> Jangan menjalankan `db:seed` di produksi: seeder berisi data contoh (santri palsu, akun `ustadz`/`wali` dengan password `password`).

---

## Kalau deploy gagal

| Gejala                               | Kemungkinan penyebab                                                              |
| ------------------------------------ | --------------------------------------------------------------------------------- |
| `Permission denied (publickey)`      | Kunci publik belum di-_Authorize_ di cPanel, atau `SSH_PRIVATE_KEY` tidak lengkap |
| `Host key verification failed`       | `SSH_KNOWN_HOSTS` kosong atau salah host/port                                     |
| `rsync: command not found`           | rsync tidak tersedia di server; hubungi support Rumahweb                          |
| Error versi PHP / `composer`         | Atur PHP 8.4 di Select PHP Version atau isi variable `PHP_BIN`                    |
| Situs tertahan di "Sedang perawatan" | Jalankan `php artisan up` di folder aplikasi                                      |
| Error 500 setelah deploy             | Lihat `storage/logs/laravel-*.log`, periksa `.env` (APP_KEY, DB_*)                |
