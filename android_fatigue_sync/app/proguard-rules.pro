# Pertahankan seluruh kelas aplikasi utama
-keep class com.bmcproject.fatiguesync.** { *; }

# Health Connect & Protobuf / SafeParcelable
-keep class androidx.health.connect.** { *; }
-keep class androidx.health.platform.** { *; }
-dontwarn androidx.health.**

# WorkManager
-keep class * extends androidx.work.Worker
-keep class * extends androidx.work.CoroutineWorker
-keep class * extends androidx.work.ListenableWorker

# Coroutines
-dontwarn kotlinx.coroutines.**
