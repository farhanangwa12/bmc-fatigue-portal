package com.bmcproject.fatiguesync

import android.app.AlarmManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.net.ConnectivityManager
import android.net.NetworkCapabilities
import android.os.Build
import androidx.work.BackoffPolicy
import androidx.work.Constraints
import androidx.work.ExistingPeriodicWorkPolicy
import androidx.work.ExistingWorkPolicy
import androidx.work.NetworkType
import androidx.work.OneTimeWorkRequestBuilder
import androidx.work.PeriodicWorkRequestBuilder
import androidx.work.WorkManager
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Date
import java.util.Locale
import java.util.concurrent.TimeUnit

object SyncScheduler {

    private const val REQ_MORNING = 600
    private const val REQ_MORNING_RETRY_1 = 730
    private const val REQ_MORNING_RETRY_2 = 815
    private const val REQ_EVENING = 1800

    fun isNetworkAvailable(context: Context): Boolean {
        val cm = context.getSystemService(Context.CONNECTIVITY_SERVICE) as? ConnectivityManager ?: return false
        val network = cm.activeNetwork ?: return false
        val caps = cm.getNetworkCapabilities(network) ?: return false
        return caps.hasCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET) &&
            caps.hasCapability(NetworkCapabilities.NET_CAPABILITY_VALIDATED)
    }

    /**
     * Menjadwalkan alarm harian tepat pukul 07:00 dan 19:00 + cadangan WorkManager periodik
     */
    fun scheduleDailyAlarms(context: Context) {
        scheduleNextExactWindow(context, 7, 0, REQ_MORNING)
        scheduleNextExactWindow(context, 7, 30, REQ_MORNING_RETRY_1)
        scheduleNextExactWindow(context, 8, 15, REQ_MORNING_RETRY_2)
        scheduleNextExactWindow(context, 19, 0, REQ_EVENING)
        ensurePeriodicFallback(context)
        checkMissedScheduledWindow(context)
    }

    /**
     * Jika jadwal 07:00, 07:30, 08:15, atau 19:00 hari ini sudah lewat tetapi belum pernah dipicu (mis. HP sempat mati/Doze),
     * otomatis tandai pending dan antrekan sinkronisasi segera saat ada koneksi internet.
     */
    private fun checkMissedScheduledWindow(context: Context) {
        val prefs = context.getSharedPreferences(SleepSyncWorker.PREFS_NAME, Context.MODE_PRIVATE)
        if (prefs.getString("nik", "").isNullOrBlank()) return

        val now = Calendar.getInstance()
        val minsNow = (now.get(Calendar.HOUR_OF_DAY) * 60) + now.get(Calendar.MINUTE)
        val slotCodeSuffix = when {
            minsNow >= 19 * 60 -> "1900"
            minsNow >= (8 * 60 + 15) -> "0815"
            minsNow >= (7 * 60 + 30) -> "0730"
            minsNow >= 7 * 60 -> "0700"
            else -> return
        }
        val dayKey = SimpleDateFormat("yyyy-MM-dd", Locale.US).format(now.time)
        val slotKey = "${dayKey}_$slotCodeSuffix"
        val lastSlot = prefs.getString("last_scheduled_slot", "")
        if (lastSlot != slotKey) {
            prefs.edit().putString("last_scheduled_slot", slotKey).apply()
            enqueueImmediateSync(context)
        }
    }

    private fun scheduleNextExactWindow(context: Context, hour: Int, minute: Int, requestCode: Int) {
        val alarmManager = context.getSystemService(Context.ALARM_SERVICE) as AlarmManager
        val intent = Intent(context, SyncAlarmReceiver::class.java).apply {
            putExtra("hour", hour)
            putExtra("minute", minute)
            putExtra("req_code", requestCode)
        }
        val pendingIntent = PendingIntent.getBroadcast(
            context,
            requestCode,
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        val cal = Calendar.getInstance().apply {
            set(Calendar.HOUR_OF_DAY, hour)
            set(Calendar.MINUTE, minute)
            set(Calendar.SECOND, 0)
            set(Calendar.MILLISECOND, 0)
            if (timeInMillis <= System.currentTimeMillis()) {
                add(Calendar.DAY_OF_YEAR, 1)
            }
        }

        val canExact = Build.VERSION.SDK_INT < Build.VERSION_CODES.S || alarmManager.canScheduleExactAlarms()
        if (canExact) {
            alarmManager.setExactAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, cal.timeInMillis, pendingIntent)
        } else {
            alarmManager.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, cal.timeInMillis, pendingIntent)
        }
    }

    /**
     * Cadangan sinkronisasi periodik tiap 1 jam jika alarm ditahan oleh penghemat baterai OEM
     */
    fun ensurePeriodicFallback(context: Context) {
        val constraints = Constraints.Builder()
            .setRequiredNetworkType(NetworkType.CONNECTED)
            .build()

        val periodic = PeriodicWorkRequestBuilder<SleepSyncWorker>(1, TimeUnit.HOURS)
            .setConstraints(constraints)
            .setBackoffCriteria(BackoffPolicy.EXPONENTIAL, 5, TimeUnit.MINUTES)
            .build()

        WorkManager.getInstance(context).enqueueUniquePeriodicWork(
            "bmc_sleep_periodic_sync",
            ExistingPeriodicWorkPolicy.KEEP,
            periodic
        )
    }

    /**
     * Menjalankan worker sinkronisasi (otomatis menunggu/pending hingga koneksi internet tersedia)
     */
    fun enqueueImmediateSync(context: Context) {
        val prefs = context.getSharedPreferences(SleepSyncWorker.PREFS_NAME, Context.MODE_PRIVATE)
        val editor = prefs.edit().putBoolean("pending_auto_sync", true)
        if (!isNetworkAvailable(context)) {
            val nowStr = SimpleDateFormat("dd/MM/yyyy HH:mm", Locale.getDefault()).format(Date())
            editor.putString("last_sync_status", "$nowStr — Menunggu koneksi internet (pending)...")
        }
        editor.apply()

        val constraints = Constraints.Builder()
            .setRequiredNetworkType(NetworkType.CONNECTED)
            .build()

        val request = OneTimeWorkRequestBuilder<SleepSyncWorker>()
            .setConstraints(constraints)
            .setBackoffCriteria(BackoffPolicy.EXPONENTIAL, 5, TimeUnit.MINUTES)
            .build()

        WorkManager.getInstance(context).enqueueUniqueWork(
            "bmc_sleep_auto_sync",
            ExistingWorkPolicy.REPLACE,
            request
        )
    }
}
