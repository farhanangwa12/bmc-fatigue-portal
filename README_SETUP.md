# Paket Bersih Sistem Jam Tidur Driver (Fatigue Check) & Master Data

Paket ini berisi source code bersih siap pakai tanpa data perusahaan atau data driver.

## Isi Paket
1. `web/` — Aplikasi web PHP MVC:
   - **Jam Tidur Driver (Fatigue Check)** (`SleeptimeController`, `SleepRecord`)
   - **Member Management** (`MemberController`, `Member`)
   - **User Management & Role** (`UserController`, `User`, `Role`)
   - **Master Data & Device Fatigue** (`SettingController`, `MasterData`)
   - **Pengaturan Sistem** (`SettingController`, `Setting`)
   - **Profil Saya** (`ProfileController`)
2. `database/schema_clean.sql` — Kerangka 10 tabel database bersih + role default + 1 akun Super Admin awal.
3. `android_fatigue_sync/` — Source code lengkap aplikasi Android BMC Fatigue Sync (Health Connect).
4. `ios_fatigue_sync/` — Source code lengkap aplikasi iPhone/iOS BMC Fatigue Sync (Apple HealthKit).

## Langkah Instalasi Web & Database
1. Buat database MySQL/MariaDB baru (misalnya `db_fatigue`).
2. Import `database/schema_clean.sql` ke database tersebut.
3. Salin `web/app/config/db.example.php` menjadi `web/app/config/db.php`, lalu sesuaikan `DB_HOST`, `DB_USER`, `DB_PASS`, dan `DB_NAME`.
4. Pastikan folder `web/app/uploads/` dan `web/public/downloads/` memiliki izin tulis (*writable*) oleh web server.
5. Akses `https://DOMAIN-SERVER-ANDA/app/index.php` dan login dengan akun default:
   - **Username / NIK**: `admin`
   - **Password**: `password` *(segera ganti password melalui menu **Profil Saya** setelah login!)*
6. Masuk ke menu **Settings** untuk mengatur Nama Perusahaan dan Logo Perusahaan Anda.

## Langkah Konfigurasi & Build Aplikasi Android
1. Buka `android_fatigue_sync/app/src/main/java/com/bmcproject/fatiguesync/SleepSyncWorker.kt`.
2. Ganti URL server dengan URL server BMC Portal Anda yang sebenarnya.
3. Build APK menggunakan Android Studio atau Gradle (`assembleRelease` / `assembleDebug`), lalu letakkan file APK di `web/public/downloads/BMCFatigueSync.apk` dan perbarui `web/public/downloads/version.json`.

> **Kredit:** Base project dari **Team IT KBU**, disesuaikan untuk **BMC Project**.
