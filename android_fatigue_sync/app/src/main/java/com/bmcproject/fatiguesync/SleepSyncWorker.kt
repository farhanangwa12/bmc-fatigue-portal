package com.bmcproject.fatiguesync

import android.content.Context
import android.os.Build
import android.provider.Settings
import androidx.health.connect.client.HealthConnectClient
import androidx.health.connect.client.permission.HealthPermission
import androidx.health.connect.client.records.SleepSessionRecord
import androidx.health.connect.client.request.ReadRecordsRequest
import androidx.health.connect.client.time.TimeRangeFilter
import androidx.work.CoroutineWorker
import androidx.work.WorkerParameters
import org.json.JSONObject
import java.io.OutputStreamWriter
import java.net.HttpURLConnection
import java.net.URL
import java.time.Instant
import java.time.LocalDateTime
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.time.temporal.ChronoUnit

class SleepSyncWorker(
    appContext: Context,
    workerParams: WorkerParameters
) : CoroutineWorker(appContext, workerParams) {

    companion object {
        const val VERIFY_URL  = "https://scholar-usr-removing-orbit.trycloudflare.com/app/index.php?url=sleeptime/apiVerifyDriver"
        const val SYNC_URL    = "https://scholar-usr-removing-orbit.trycloudflare.com/app/index.php?url=sleeptime/apiSync"
        const val VERSION_URL = "https://scholar-usr-removing-orbit.trycloudflare.com/app/index.php?url=sleeptime/apiAppVersion"
        const val PREFS_NAME  = "bmc_fatigue_prefs"

        fun getDeviceIdentity(context: Context): Triple<String, String, String> {
            val did = Settings.Secure.getString(context.contentResolver, Settings.Secure.ANDROID_ID) ?: "unknown-android"
            val dname = "${Build.MANUFACTURER.replaceFirstChar { it.uppercase() }} ${Build.MODEL} (Android ${Build.VERSION.RELEASE})"
            return Triple(did, dname, BuildConfig.VERSION_NAME)
        }

        fun postJsonRaw(endpointUrl: String, token: String?, jsonBody: String): Pair<Int, String> {
            val conn = (URL(endpointUrl).openConnection() as HttpURLConnection).apply {
                requestMethod = "POST"
                connectTimeout = 12000
                readTimeout = 12000
                doOutput = true
                setRequestProperty("Content-Type", "application/json; charset=UTF-8")
                if (!token.isNullOrEmpty()) {
                    setRequestProperty("X-API-Token", token)
                }
            }
            OutputStreamWriter(conn.outputStream, "UTF-8").use { it.write(jsonBody) }
            val code = conn.responseCode
            val stream = if (code in 200..299) conn.inputStream else conn.errorStream
            val respText = stream?.bufferedReader()?.readText() ?: ""
            return Pair(code, respText)
        }

        private fun saveLastSync(prefs: android.content.SharedPreferences, text: String) {
            prefs.edit().putString("last_sync_status", text).apply()
        }

        private fun detectShiftFromSleep(
            startLocal: java.time.ZonedDateTime,
            endLocal: java.time.ZonedDateTime
        ): String {
            val startHour = startLocal.hour
            val endHour = endLocal.hour
            val mins = ChronoUnit.MINUTES.between(startLocal, endLocal)
            // Tidur singkat jam istirahat siang (11:00 - 15:59, < 2.5 jam) -> istirahat kerja Shift 1 (Pagi)
            if (mins in 1..149 && endLocal.toLocalDate() == startLocal.toLocalDate() && startHour in 11..14 && endHour in 11..15) {
                return "Shift 1 (Pagi)"
            }
            // Tidur malam/dini hari & bangun pagi (02:00 - 11:59) -> persiapan Shift 1 (Pagi)
            if (endHour in 2..11 && (startHour >= 18 || startHour <= 4)) {
                return "Shift 1 (Pagi)"
            }
            // Tidur pagi/siang & bangun siang/sore/malam -> persiapan Shift 2 (Malam)
            if (endHour in 12..23 || startHour in 5..15) {
                return "Shift 2 (Malam)"
            }
            return if (endHour in 2..11) "Shift 1 (Pagi)" else "Shift 2 (Malam)"
        }

        private suspend fun readAllSleepRecords(
            client: HealthConnectClient,
            start: Instant,
            end: Instant
        ): List<SleepSessionRecord> {
            val out = mutableListOf<SleepSessionRecord>()
            var token: String? = null
            do {
                val resp = client.readRecords(
                    ReadRecordsRequest(
                        recordType = SleepSessionRecord::class,
                        timeRangeFilter = TimeRangeFilter.between(start, end),
                        pageSize = 500,
                        pageToken = token
                    )
                )
                out.addAll(resp.records)
                token = resp.pageToken
            } while (!token.isNullOrEmpty())
            return out
        }

        suspend fun performSync(context: Context, forceBackfill: Boolean = false, isBackground: Boolean = false): Pair<Result, String> {
            val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
            val nik = prefs.getString("nik", "")?.trim() ?: ""
            if (nik.isEmpty()) {
                return Pair(Result.success(), "NIK belum diisi.")
            }

            val nowStr = LocalDateTime.now().format(DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm"))

            if (!SyncScheduler.isNetworkAvailable(context)) {
                prefs.edit().putBoolean("pending_auto_sync", true).apply()
                val msg = "$nowStr — Tidak ada koneksi internet, menunggu koneksi (pending)..."
                saveLastSync(prefs, msg)
                SyncScheduler.enqueueImmediateSync(context)
                return Pair(Result.retry(), msg)
            }

            return try {
                val (deviceId, deviceName, appVer) = getDeviceIdentity(context)

                // 1. Verifikasi NIK & ambil api_token terbaru dari server
                val verifyPayload = JSONObject().apply {
                    put("nik", nik)
                    put("device_id", deviceId)
                    put("device_name", deviceName)
                    put("app_version", appVer)
                }
                val (_, verifyResp) = postJsonRaw(VERIFY_URL, null, verifyPayload.toString())
                val verifyJson = JSONObject(verifyResp)
                if (!verifyJson.optBoolean("success", false)) {
                    val msg = "$nowStr — Gagal verifikasi NIK: ${verifyJson.optString("message")}"
                    saveLastSync(prefs, msg)
                    return Pair(Result.failure(), msg)
                }

                val token = verifyJson.optString("api_token", "")
                val drv = verifyJson.optJSONObject("driver")
                val officialNik = drv?.optString("nik", nik) ?: nik

                // 2. Cek Health Connect
                if (HealthConnectClient.getSdkStatus(context) != HealthConnectClient.SDK_AVAILABLE) {
                    val msg = "$nowStr — Health Connect tidak tersedia"
                    saveLastSync(prefs, msg)
                    return Pair(Result.failure(), msg)
                }

                val hcClient = HealthConnectClient.getOrCreate(context)
                val readSleepPerm = HealthPermission.getReadPermission(SleepSessionRecord::class)
                val bgPerm = HealthPermission.PERMISSION_READ_HEALTH_DATA_IN_BACKGROUND
                val granted = hcClient.permissionController.getGrantedPermissions()
                if (!granted.contains(readSleepPerm)) {
                    val msg = "$nowStr — Izin baca Tidur Health Connect belum aktif"
                    saveLastSync(prefs, msg)
                    return Pair(Result.failure(), msg)
                }
                if (isBackground && !granted.contains(bgPerm)) {
                    val msg = "$nowStr — Izin 'Baca data di latar belakang' Health Connect belum aktif. Ketuk 'Izin Health Connect' di aplikasi."
                    saveLastSync(prefs, msg)
                    return Pair(Result.failure(), msg)
                }

                // 3. Cek apakah sinkronisasi awal / paksa sinkron 29 hari terakhir, atau sinkron rutin 3 hari terakhir (catch-up jika sempat offline)
                val initialBackfillDone = prefs.getBoolean("initial_backfill_done", false)
                val readHistory = forceBackfill || !initialBackfillDone
                val now = Instant.now()
                val startRange = if (readHistory) {
                    now.minus(29, ChronoUnit.DAYS)
                } else {
                    now.minus(3, ChronoUnit.DAYS)
                }

                val sleepRecords = readAllSleepRecords(hcClient, startRange, now.plus(1, ChronoUnit.DAYS))

                val zone = ZoneId.systemDefault()
                val timeFmt = DateTimeFormatter.ofPattern("HH:mm")
                val dateFmt = DateTimeFormatter.ofPattern("yyyy-MM-dd")

                val totalRaw = sleepRecords.size
                val records = sleepRecords
                    .filter { ChronoUnit.MINUTES.between(it.startTime, it.endTime) >= 10 }
                    .sortedBy { it.endTime }

                if (records.isEmpty()) {
                    prefs.edit().putBoolean("pending_auto_sync", false).apply()
                    val msg = if (readHistory) {
                        "$nowStr — Izin baca Tidur sudah aktif, tetapi Health Connect berisi $totalRaw sesi tidur (29 hari terakhir). Artinya Mi Fitness belum menulis data Tidur ke Health Connect. Ketuk 'Cek Data di Health Connect' untuk memastikan."
                    } else {
                        "$nowStr — Belum ada data tidur terbaru di Health Connect"
                    }
                    saveLastSync(prefs, msg)
                    return Pair(Result.success(), msg)
                }

                val grouped = records.groupBy { rec ->
                    val startLocal = rec.startTime.atZone(zone)
                    val endLocal = rec.endTime.atZone(zone)
                    // Periode 18:00 H-1 s/d 18:00 H: tidur yang berakhir >= 18:00 masuk ke periode tanggal hari berikutnya
                    val periodDate = if (endLocal.hour >= 18) {
                        endLocal.toLocalDate().plusDays(1)
                    } else {
                        endLocal.toLocalDate()
                    }
                    val tgl = periodDate.format(dateFmt)
                    val mins = ChronoUnit.MINUTES.between(startLocal, endLocal)
                    val isDayWindow = endLocal.toLocalDate() == startLocal.toLocalDate() &&
                        startLocal.hour in 6..17 && endLocal.hour in 6..18
                    val isDayNap = mins in 1..149 && endLocal.toLocalDate() == startLocal.toLocalDate() &&
                        startLocal.hour in 11..14 && endLocal.hour in 11..15
                    val isNightNap = mins in 1..149 &&
                        (startLocal.hour >= 23 || startLocal.hour <= 3) && (endLocal.hour >= 23 || endLocal.hour <= 4)
                    val slot = when {
                        isDayNap -> "day_nap"
                        isNightNap -> "night_nap"
                        isDayWindow -> "day_extra"
                        else -> "night_main"
                    }
                    Pair(tgl, slot)
                }.mapValues { (_, list) ->
                    list.maxByOrNull { ChronoUnit.MINUTES.between(it.startTime, it.endTime) }!!
                }

                var sentCount = 0
                var lastTanggal = "-"
                var lastDurasi = 0.0
                var lastStatus = "-"

                for ((key, rec) in grouped.entries.sortedBy { it.value.endTime }) {
                    val startLocal = rec.startTime.atZone(zone)
                    val endLocal = rec.endTime.atZone(zone)
                    val syncPayload = JSONObject().apply {
                        put("nik", officialNik)
                        put("tanggal", key.first)
                        put("shift", "-")
                        put("no_unit", "")
                        put("jam_mulai_tidur", startLocal.format(timeFmt))
                        put("jam_bangun", endLocal.format(timeFmt))
                        put("sumber", "Mi Fitness / Health Connect")
                        put("device_id", deviceId)
                        put("device_name", deviceName)
                        put("app_version", appVer)
                    }
                    val (code, syncResp) = postJsonRaw(SYNC_URL, token, syncPayload.toString())
                    val syncJson = JSONObject(syncResp)
                    if (syncJson.optBoolean("success", false)) {
                        sentCount++
                        lastTanggal = key.first
                        val data = syncJson.optJSONObject("data")
                        lastDurasi = data?.optDouble("durasi_tidur", 0.0) ?: 0.0
                        lastStatus = data?.optString("status_fit", "-") ?: "-"
                    } else if (code >= 500) {
                        prefs.edit().putBoolean("pending_auto_sync", true).apply()
                        val msg = "$nowStr — Gagal sinkron ($code), menunggu coba ulang otomatis"
                        saveLastSync(prefs, msg)
                        return Pair(Result.retry(), msg)
                    }
                }

                val editor = prefs.edit().putBoolean("pending_auto_sync", false)
                if (readHistory && sentCount > 0) {
                    editor.putBoolean("initial_backfill_done", true)
                }
                editor.apply()

                val msg = if (readHistory) {
                    "$nowStr — Ditemukan $totalRaw sesi di Health Connect; $sentCount data terkirim (Terbaru: $lastTanggal • $lastDurasi Jam • $lastStatus)"
                } else {
                    "$nowStr — Terkirim otomatis: $lastDurasi Jam ($lastStatus) [$sentCount data]"
                }
                saveLastSync(prefs, msg)
                Pair(Result.success(), msg)
            } catch (sec: SecurityException) {
                val msg = "$nowStr — Izin latar belakang Health Connect ditolak oleh sistem (${sec.message}). Aktifkan izin di 'Izin Health Connect'."
                saveLastSync(prefs, msg)
                return Pair(Result.failure(), msg)
            } catch (e: Exception) {
                prefs.edit().putBoolean("pending_auto_sync", true).apply()
                val msg = "$nowStr — Kendala koneksi/sinkron (pending, otomatis kirim saat online): ${e.message}"
                saveLastSync(prefs, msg)
                Pair(Result.retry(), msg)
            }
        }
    }

    override suspend fun doWork(): Result {
        return performSync(applicationContext, forceBackfill = false, isBackground = true).first
    }
}
