# BMC Project — Fatigue Check & OHS Portal

Sistem Informasi Manajemen Jam Tidur Driver (*Fatigue Check*), Master Data, serta aplikasi mobile pendamping (**Android Health Connect** & **iOS Apple HealthKit**) untuk **BMC Project**.

> **Credit / Attribution:**  
> **Base project dari Team IT KBU.**  
> Dikembangkan ulang dan disesuaikan untuk kebutuhan **BMC Project** dengan tetap mempertahankan kredit pengembang awal di halaman login dan aplikasi.

---

## Struktur Proyek

1. `web/` — Aplikasi Web PHP MVC (**BMC Portal**):
   - **Jam Tidur Driver (Fatigue Check)** (`SleeptimeController`, `SleepRecord`)
   - **Member Management** (`MemberController`, `Member`)
   - **User Management & Role** (`UserController`, `User`, `Role`)
   - **Master Data & Device Fatigue** (`SettingController`, `MasterData`)
   - **Pengaturan Sistem** (`SettingController`, `Setting`)
   - **Profil Saya** (`ProfileController`)
2. `database/schema_clean.sql` — Skema 10 tabel database bersih + role default + akun Super Admin awal (`BMC Project`).
3. `android_fatigue_sync/` — Aplikasi Android **BMC Fatigue Sync** (Kotlin + Google Health Connect).
4. `ios_fatigue_sync/` — Aplikasi iPhone/iOS **BMC Fatigue Sync** (SwiftUI + Apple HealthKit).
5. `.github/workflows/build-mobile.yml` — GitHub Actions CI/CD untuk build otomatis **Android APK** dan **iOS IPA** serta publikasi ke GitHub Releases.

---

## Instalasi Web & Database

1. Buat database MySQL/MariaDB baru (misalnya `db_fatigue`).
2. Import `database/schema_clean.sql` ke database tersebut.
3. Salin `web/app/config/db.example.php` menjadi `web/app/config/db.php`, lalu sesuaikan `DB_HOST`, `DB_USER`, `DB_PASS`, dan `DB_NAME`.
4. Pastikan folder `web/app/uploads/` dan `web/public/downloads/` memiliki izin tulis (*writable*).
5. Akses `https://DOMAIN-SERVER-ANDA/app/index.php` dan login dengan akun default:
   - **Username / NIK**: `admin`
   - **Password**: `password` *(segera ganti melalui menu **Profil Saya**)*

---

## Aplikasi Mobile (Android & iOS)

Unduh langsung versi terbaru melalui halaman **[GitHub Releases](../../releases/latest)**:

- **Android (`BMCFatigueSync.apk`)**: Mendukung Android 8+ dengan **Google Health Connect** (sinkronisasi Mi Fitness / smartwatch ke BMC Portal).
- **iPhone / iOS (`BMCFatigueSync.ipa`)**: Mendukung iOS 16+ dengan **Apple Health (HealthKit)**. *(IPA unsigned — pasang melalui AltStore, Sideloadly, TrollStore, atau re-sign dengan sertifikat Apple Developer / Enterprise).*

---

## Kredit

- **Base Project:** Team IT KBU
- **Rebrand & Pengembangan Mobile (Android + iOS):** BMC Project
