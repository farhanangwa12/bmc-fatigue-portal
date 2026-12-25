# BMC Fatigue Sync (Android — Mi Fitness / Health Connect)

Aplikasi pendamping ringan untuk HP Android semua merek (Samsung, Infinix, Oppo, Xiaomi, dan lainnya; minimal Android 8) yang mendukung **Health Connect**. Aplikasi membaca data jam tidur dari **Mi Fitness → Health Connect** lalu mengirimkannya otomatis ke **OHS Portal**.

## 1. Pengaturan di HP driver
1. Buka **Mi Fitness → Profil → Data pihak ketiga (Third-party data) → Health Connect**, lalu aktifkan izin **Tidur (Sleep)**.
2. Pastikan riwayat tidur dari smartband sudah muncul di **Health Connect → Data dan akses → Tidur**. Letak menu ini berbeda tiap merek HP; tombol **Cek Data di Health Connect** di aplikasi membukanya langsung.
3. Atur baterai aplikasi BMC Fatigue Sync dan Mi Fitness ke **Tidak dibatasi** agar sinkronisasi otomatis tidak dimatikan sistem.

## 2. Cara build APK
Proyek tidak punya `gradlew`. Panduan lengkap ada di skill `android-fatigue-sync-release` (`.agents/skills/`). Ringkasnya: naikkan versi di `app/build.gradle.kts` dan `public/downloads/version.json`, build `assembleDebug`, lalu salin APK ke `public/downloads/BMCFatigueSync.apk`.

## 3. Cara pakai di lapangan
1. Isi **NIK / Mine Permit ID** lalu tekan **Simpan & Verifikasi NIK**.
2. Tekan **Izinkan Akses Health Connect** (cukup sekali di awal).
3. Setelah itu sinkronisasi berjalan otomatis pukul 07:00 dan 19:00 selama HP terhubung internet. Tombol **Sinkronkan Data Tidur Sekarang** dipakai untuk sinkron manual.
