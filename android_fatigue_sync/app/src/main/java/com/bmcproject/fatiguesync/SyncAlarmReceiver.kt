package com.bmcproject.fatiguesync

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.os.PowerManager
import androidx.work.ListenableWorker
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch

class SyncAlarmReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        val appCtx = context.applicationContext
        val pendingResult = goAsync()
        val pm = appCtx.getSystemService(Context.POWER_SERVICE) as PowerManager
        val wl = pm.newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "BMCFatigueSync:AlarmSync")
        wl.acquire(45_000L)

        CoroutineScope(Dispatchers.IO).launch {
            try {
                val hour = intent.getIntExtra("hour", -1)
                val minute = intent.getIntExtra("minute", 0)
                if (hour == 7 || hour == 8 || hour == 19) {
                    val dayKey = java.text.SimpleDateFormat("yyyy-MM-dd", java.util.Locale.US).format(java.util.Date())
                    val slotCode = String.format(java.util.Locale.US, "%s_%02d%02d", dayKey, hour, minute)
                    appCtx.getSharedPreferences(SleepSyncWorker.PREFS_NAME, Context.MODE_PRIVATE)
                        .edit()
                        .putString("last_scheduled_slot", slotCode)
                        .apply()
                }

                // Jadwalkan ulang alarm berikutnya segera
                SyncScheduler.scheduleDailyAlarms(appCtx)

                // Eksekusi sinkronisasi langsung di background (agar tidak tertunda oleh WorkManager OEM)
                val (res, _) = SleepSyncWorker.performSync(appCtx, forceBackfill = false, isBackground = true)
                if (res is ListenableWorker.Result.Retry) {
                    // Jika sedang offline atau gagal jaringan, antrekan WorkManager saat internet aktif
                    SyncScheduler.enqueueImmediateSync(appCtx)
                }
            } catch (_: Exception) {
                SyncScheduler.enqueueImmediateSync(appCtx)
            } finally {
                if (wl.isHeld) wl.release()
                pendingResult.finish()
            }
        }
    }
}
