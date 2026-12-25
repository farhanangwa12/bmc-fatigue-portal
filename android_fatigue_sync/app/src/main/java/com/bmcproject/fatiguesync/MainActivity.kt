package com.bmcproject.fatiguesync

import android.app.AlertDialog
import android.content.Context
import android.content.Intent
import android.graphics.BitmapFactory
import android.graphics.Color
import android.graphics.Typeface
import android.graphics.drawable.ColorDrawable
import android.graphics.drawable.GradientDrawable
import android.net.ConnectivityManager
import android.net.Network
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.provider.Settings
import android.view.Gravity
import android.view.View
import android.widget.Button
import android.widget.EditText
import android.widget.FrameLayout
import android.widget.ImageView
import android.widget.LinearLayout
import android.widget.ProgressBar
import android.widget.ScrollView
import android.widget.TextView
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.FileProvider
import androidx.health.connect.client.HealthConnectClient
import androidx.health.connect.client.PermissionController
import androidx.health.connect.client.permission.HealthPermission
import androidx.health.connect.client.records.SleepSessionRecord
import androidx.lifecycle.lifecycleScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import org.json.JSONObject
import java.io.File
import java.io.FileOutputStream
import java.net.HttpURLConnection
import java.net.URL

class MainActivity : AppCompatActivity() {

    private lateinit var healthConnectClient: HealthConnectClient
    private val requiredPermissions = setOf(
        HealthPermission.getReadPermission(SleepSessionRecord::class),
        HealthPermission.PERMISSION_READ_HEALTH_DATA_IN_BACKGROUND
    )
    private val coreSleepPermission = HealthPermission.getReadPermission(SleepSessionRecord::class)

    private lateinit var etNik: EditText
    private lateinit var btnVerify: Button
    private lateinit var tvDriverCard: TextView
    private lateinit var tvScheduleCard: TextView
    private lateinit var tvUpdateBanner: TextView
    private lateinit var tvStatus: TextView
    private lateinit var tvLogoFallback: TextView
    private lateinit var ivCompanyLogo: ImageView

    private var pendingApkFile: File? = null
    private var lastPromptedVersionCode: Int = 0
    private var activeUpdateDialog: AlertDialog? = null
    private var updatePollJob: Job? = null
    private var networkCallback: ConnectivityManager.NetworkCallback? = null
    private var isForegroundSyncRunning: Boolean = false

    private val requestPermissionLauncher =
        registerForActivityResult(PermissionController.createRequestPermissionResultContract()) { granted ->
            if (granted.contains(coreSleepPermission)) {
                val bgGranted = granted.contains(HealthPermission.PERMISSION_READ_HEALTH_DATA_IN_BACKGROUND)
                tvStatus.text = if (bgGranted) {
                    "Izin Health Connect & latar belakang aktif. Sedang menyinkronkan data tidur..."
                } else {
                    "Izin Tidur aktif (catatan: aktifkan juga 'Baca di latar belakang' agar sinkron 07:00/19:00 berjalan saat aplikasi tertutup)."
                }
                tvStatus.setTextColor(Color.parseColor("#059669"))
                SyncScheduler.scheduleDailyAlarms(this)
                val nik = etNik.text.toString().trim()
                if (nik.isNotEmpty()) {
                    runForegroundSyncNow()
                }
            } else {
                tvStatus.text = "Izin baca data Tidur Health Connect belum diberikan."
                tvStatus.setTextColor(Color.parseColor("#DC2626"))
            }
        }

    private fun runForegroundSyncNow(forceBackfill: Boolean = false) {
        if (isForegroundSyncRunning) return
        isForegroundSyncRunning = true
        lifecycleScope.launch {
            try {
                tvStatus.text = "Sedang membaca Health Connect & mengirim data tidur ke server..."
                tvStatus.setTextColor(Color.parseColor("#1E3A8A"))
                val (result, msg) = withContext(Dispatchers.IO) {
                    SleepSyncWorker.performSync(this@MainActivity, forceBackfill)
                }
                tvStatus.text = "Status Terakhir:\n$msg"
                tvStatus.setTextColor(
                    if (result is androidx.work.ListenableWorker.Result.Failure) {
                        Color.parseColor("#DC2626")
                    } else {
                        Color.parseColor("#065F46")
                    }
                )
            } finally {
                isForegroundSyncRunning = false
            }
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        val prefs = getSharedPreferences(SleepSyncWorker.PREFS_NAME, Context.MODE_PRIVATE)

        val scroll = ScrollView(this).apply {
            setBackgroundColor(Color.parseColor("#F1F5F9"))
        }

        fun Int.dp(): Int = (this * resources.displayMetrics.density).toInt()

        val root = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(16.dp(), 20.dp(), 16.dp(), 20.dp())
        }

        val headerRow = LinearLayout(this).apply {
            orientation = LinearLayout.HORIZONTAL
            gravity = Gravity.CENTER_VERTICAL
        }
        val logoContainer = FrameLayout(this).apply {
            background = GradientDrawable().apply {
                setColor(Color.WHITE)
                cornerRadius = 10.dp().toFloat()
                setStroke(1.dp(), Color.parseColor("#E2E8F0"))
            }
            setPadding(4.dp(), 4.dp(), 4.dp(), 4.dp())
            layoutParams = LinearLayout.LayoutParams(40.dp(), 40.dp()).apply {
                marginEnd = 10.dp()
            }
        }
        tvLogoFallback = TextView(this).apply {
            text = "BMC"
            textSize = 11f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.WHITE)
            gravity = Gravity.CENTER
            background = GradientDrawable(
                GradientDrawable.Orientation.TL_BR,
                intArrayOf(Color.parseColor("#0F172A"), Color.parseColor("#1E3A8A"))
            ).apply {
                cornerRadius = 8.dp().toFloat()
            }
            layoutParams = FrameLayout.LayoutParams(
                FrameLayout.LayoutParams.MATCH_PARENT,
                FrameLayout.LayoutParams.MATCH_PARENT
            )
        }
        ivCompanyLogo = ImageView(this).apply {
            visibility = View.GONE
            scaleType = ImageView.ScaleType.FIT_CENTER
            layoutParams = FrameLayout.LayoutParams(
                FrameLayout.LayoutParams.MATCH_PARENT,
                FrameLayout.LayoutParams.MATCH_PARENT
            )
        }
        logoContainer.addView(tvLogoFallback)
        logoContainer.addView(ivCompanyLogo)
        loadCachedCompanyLogo()
        val titleCol = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
        }
        val titleLine = LinearLayout(this).apply {
            orientation = LinearLayout.HORIZONTAL
            gravity = Gravity.CENTER_VERTICAL
        }
        val header = TextView(this).apply {
            text = "BMC Fatigue Sync"
            textSize = 18f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.parseColor("#0F172A"))
        }
        val tvVersionBadge = TextView(this).apply {
            text = "v${BuildConfig.VERSION_NAME}"
            textSize = 10.5f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.parseColor("#1D4ED8"))
            setPadding(8.dp(), 2.dp(), 8.dp(), 2.dp())
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#DBEAFE"))
                cornerRadius = 20.dp().toFloat()
            }
            layoutParams = LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.WRAP_CONTENT,
                LinearLayout.LayoutParams.WRAP_CONTENT
            ).apply {
                marginStart = 8.dp()
            }
        }
        titleLine.addView(header)
        titleLine.addView(tvVersionBadge)
        val subHeader = TextView(this).apply {
            text = "Sinkronisasi Jam Tidur • BMC Portal"
            textSize = 12f
            setTextColor(Color.parseColor("#64748B"))
        }
        titleCol.addView(titleLine)
        titleCol.addView(subHeader)
        headerRow.addView(logoContainer)
        headerRow.addView(titleCol)

        tvUpdateBanner = TextView(this).apply {
            visibility = View.GONE
            textSize = 12.5f
            setTypeface(null, Typeface.BOLD)
            setPadding(14.dp(), 10.dp(), 14.dp(), 10.dp())
            setTextColor(Color.parseColor("#92400E"))
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#FEF3C7"))
                cornerRadius = 12.dp().toFloat()
                setStroke(1.dp(), Color.parseColor("#F59E0B"))
            }
        }

        val cardBox = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(16.dp(), 16.dp(), 16.dp(), 16.dp())
            background = GradientDrawable().apply {
                setColor(Color.WHITE)
                cornerRadius = 18.dp().toFloat()
                setStroke(1.dp(), Color.parseColor("#E2E8F0"))
            }
        }

        val lblNik = TextView(this).apply {
            text = "NIK / Mine Permit ID"
            textSize = 12.5f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.parseColor("#334155"))
            setPadding(0, 0, 0, 6.dp())
        }

        val nikRow = LinearLayout(this).apply {
            orientation = LinearLayout.HORIZONTAL
            gravity = Gravity.CENTER_VERTICAL
        }
        etNik = EditText(this).apply {
            hint = ""
            setText(prefs.getString("nik", ""))
            textSize = 14f
            setTextColor(Color.parseColor("#0F172A"))
            setPadding(12.dp(), 9.dp(), 12.dp(), 9.dp())
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#F8FAFC"))
                cornerRadius = 10.dp().toFloat()
                setStroke(1.dp(), Color.parseColor("#CBD5E1"))
            }
            layoutParams = LinearLayout.LayoutParams(0, 40.dp(), 1f).apply {
                marginEnd = 8.dp()
            }
        }

        btnVerify = Button(this).apply {
            text = "Verifikasi"
            isAllCaps = false
            textSize = 12.5f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.WHITE)
            setPadding(14.dp(), 0, 14.dp(), 0)
            minHeight = 0
            minimumHeight = 0
            stateListAnimator = null
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#1E3A8A"))
                cornerRadius = 10.dp().toFloat()
            }
            layoutParams = LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.WRAP_CONTENT,
                40.dp()
            )
        }
        nikRow.addView(etNik)
        nikRow.addView(btnVerify)

        tvDriverCard = TextView(this).apply {
            visibility = View.GONE
            textSize = 12.5f
            setPadding(12.dp(), 10.dp(), 12.dp(), 10.dp())
            setTextColor(Color.parseColor("#065F46"))
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#ECFDF5"))
                cornerRadius = 12.dp().toFloat()
                setStroke(1.dp(), Color.parseColor("#A7F3D0"))
            }
        }

        val btnSyncNow = Button(this).apply {
            text = "Sinkronkan Data Tidur Sekarang"
            isAllCaps = false
            textSize = 13f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.WHITE)
            minHeight = 0
            minimumHeight = 0
            stateListAnimator = null
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#059669"))
                cornerRadius = 10.dp().toFloat()
            }
            layoutParams = LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                40.dp()
            )
        }

        val secondaryBtnRow = LinearLayout(this).apply {
            orientation = LinearLayout.HORIZONTAL
        }
        val btnPerm = Button(this).apply {
            text = "Izin Health Connect"
            isAllCaps = false
            textSize = 12f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.parseColor("#1D4ED8"))
            minHeight = 0
            minimumHeight = 0
            stateListAnimator = null
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#EFF6FF"))
                cornerRadius = 10.dp().toFloat()
                setStroke(1.dp(), Color.parseColor("#BFDBFE"))
            }
            layoutParams = LinearLayout.LayoutParams(0, 36.dp(), 1f).apply {
                marginEnd = 4.dp()
            }
        }

        val btnOpenHc = Button(this).apply {
            text = "Cek Data HC"
            isAllCaps = false
            textSize = 12f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.parseColor("#334155"))
            minHeight = 0
            minimumHeight = 0
            stateListAnimator = null
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#F1F5F9"))
                cornerRadius = 10.dp().toFloat()
                setStroke(1.dp(), Color.parseColor("#CBD5E1"))
            }
            layoutParams = LinearLayout.LayoutParams(0, 36.dp(), 1f).apply {
                marginStart = 4.dp()
            }
        }
        secondaryBtnRow.addView(btnPerm)
        secondaryBtnRow.addView(btnOpenHc)

        val btnCheckAllPerms = Button(this).apply {
            text = "Cek Semua Izin yang Diperlukan"
            isAllCaps = false
            textSize = 12f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.parseColor("#0F172A"))
            minHeight = 0
            minimumHeight = 0
            stateListAnimator = null
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#F8FAFC"))
                cornerRadius = 10.dp().toFloat()
                setStroke(1.dp(), Color.parseColor("#CBD5E1"))
            }
            layoutParams = LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                36.dp()
            )
        }

        tvScheduleCard = TextView(this).apply {
            textSize = 12f
            setPadding(12.dp(), 10.dp(), 12.dp(), 10.dp())
            setTextColor(Color.parseColor("#1E3A8A"))
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#EFF6FF"))
                cornerRadius = 12.dp().toFloat()
                setStroke(1.dp(), Color.parseColor("#BFDBFE"))
            }
            text = "Jadwal Sinkronisasi Otomatis:\n• Pukul 07:00 Pagi & 19:00 Sore setiap hari\n• Cadangan otomatis tiap 2 jam saat terhubung internet\n• Atur baterai aplikasi ke 'Tidak dibatasi'"
        }

        val lastSync = prefs.getString("last_sync_status", "Belum ada riwayat sinkronisasi.")
        tvStatus = TextView(this).apply {
            text = "Status Terakhir:\n$lastSync"
            setPadding(12.dp(), 10.dp(), 12.dp(), 10.dp())
            textSize = 12f
            setTextColor(Color.parseColor("#334155"))
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#F8FAFC"))
                cornerRadius = 12.dp().toFloat()
                setStroke(1.dp(), Color.parseColor("#E2E8F0"))
            }
        }

        fun spacer(hDp: Int) = View(this).apply {
            layoutParams = LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, hDp.dp())
        }

        cardBox.addView(lblNik)
        cardBox.addView(nikRow)
        cardBox.addView(spacer(10))
        cardBox.addView(tvDriverCard)
        cardBox.addView(spacer(10))
        cardBox.addView(btnSyncNow)
        cardBox.addView(spacer(8))
        cardBox.addView(secondaryBtnRow)
        cardBox.addView(spacer(8))
        cardBox.addView(btnCheckAllPerms)
        cardBox.addView(spacer(12))
        cardBox.addView(tvScheduleCard)
        cardBox.addView(spacer(10))
        cardBox.addView(tvStatus)

        val tvCreditFooter = TextView(this).apply {
            text = "BMC Project • Base project by Team IT KBU"
            textSize = 11f
            setTextColor(Color.parseColor("#64748B"))
            gravity = Gravity.CENTER
            setPadding(0, 14.dp(), 0, 6.dp())
        }

        root.addView(headerRow)
        root.addView(spacer(12))
        root.addView(tvUpdateBanner)
        root.addView(spacer(8))
        root.addView(cardBox)
        root.addView(tvCreditFooter)
        scroll.addView(root)
        setContentView(scroll)

        // Terapkan status kunci perangkat tersimpan
        applyDeviceLockUi(prefs.getBoolean("device_locked", false))

        // Pastikan jadwal harian 07:00 & 19:00 selalu aktif
        SyncScheduler.scheduleDailyAlarms(this)
        refreshScheduleBanner()

        // Cek pembaruan versi aplikasi otomatis saat dibuka
        checkForAppUpdate()

        val sdkStatus = HealthConnectClient.getSdkStatus(this)
        if (sdkStatus != HealthConnectClient.SDK_AVAILABLE) {
            tvStatus.text = "Health Connect belum tersedia/aktif di HP ini."
            tvStatus.setTextColor(Color.parseColor("#DC2626"))
        } else {
            healthConnectClient = HealthConnectClient.getOrCreate(this)
        }

        btnPerm.setOnClickListener {
            if (::healthConnectClient.isInitialized) {
                requestPermissionLauncher.launch(requiredPermissions)
            }
        }

        btnCheckAllPerms.setOnClickListener {
            showAllPermissionsDialog()
        }

        btnOpenHc.setOnClickListener {
            val candidates = listOf(
                "android.health.connect.action.HEALTH_HOME_SETTINGS",
                "androidx.health.ACTION_HEALTH_CONNECT_SETTINGS"
            )
            var opened = false
            for (action in candidates) {
                try {
                    startActivity(Intent(action))
                    opened = true
                    break
                } catch (_: Exception) {
                    // coba aksi berikutnya
                }
            }
            if (!opened) {
                tvStatus.text = "Tidak bisa membuka Health Connect otomatis. Buka manual: Pengaturan HP -> Health Connect -> Data dan akses -> Tidur."
                tvStatus.setTextColor(Color.parseColor("#DC2626"))
            }
        }

        btnSyncNow.setOnClickListener {
            val nik = etNik.text.toString().trim()
            if (nik.isEmpty()) {
                tvStatus.text = "NIK wajib diisi dan diverifikasi terlebih dahulu."
                tvStatus.setTextColor(Color.parseColor("#DC2626"))
                return@setOnClickListener
            }
            prefs.edit().putString("nik", nik).apply()
            runForegroundSyncNow(forceBackfill = true)
        }

        btnVerify.setOnClickListener {
            val nik = etNik.text.toString().trim()
            if (nik.isEmpty()) {
                tvStatus.text = "NIK wajib diisi terlebih dahulu."
                tvStatus.setTextColor(Color.parseColor("#DC2626"))
                return@setOnClickListener
            }
            prefs.edit().putString("nik", nik).apply()
            lifecycleScope.launch {
                val ok = verifyNikOnServer(nik, explicitVerify = true)
                if (ok) {
                    SyncScheduler.scheduleDailyAlarms(this@MainActivity)
                    runForegroundSyncNow()
                }
            }
        }

        val savedNik = etNik.text.toString().trim()
        if (savedNik.isNotEmpty()) {
            lifecycleScope.launch {
                val ok = verifyNikOnServer(savedNik, explicitVerify = false)
                if (ok && !prefs.getBoolean("initial_backfill_done", false)) {
                    runForegroundSyncNow()
                }
            }
        }
    }

    private fun refreshScheduleBanner() {
        if (!::tvScheduleCard.isInitialized) return
        val am = getSystemService(Context.ALARM_SERVICE) as android.app.AlarmManager
        val pm = getSystemService(Context.POWER_SERVICE) as android.os.PowerManager
        val canExact = Build.VERSION.SDK_INT < Build.VERSION_CODES.S || am.canScheduleExactAlarms()
        val ignoringBattery = pm.isIgnoringBatteryOptimizations(packageName)

        if (!canExact) {
            tvScheduleCard.text = "Jadwal Sinkronisasi Otomatis:\n• Pukul 07:00, 07:30, 08:15 Pagi & 19:00 Sore\n• KETUK KOTAK INI untuk mengaktifkan izin 'Alarm & pengingat' agar tepat waktu"
            tvScheduleCard.setOnClickListener {
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                    try {
                        startActivity(Intent(Settings.ACTION_REQUEST_SCHEDULE_EXACT_ALARM, Uri.parse("package:$packageName")))
                    } catch (_: Exception) {}
                }
            }
        } else if (!ignoringBattery) {
            tvScheduleCard.text = "Jadwal Sinkronisasi Otomatis:\n• Pukul 07:00, 07:30, 08:15 Pagi & 19:00 Sore\n• KETUK KOTAK INI untuk membebaskan baterai ('Tidak dibatasi') agar otomatis jalan di latar belakang"
            tvScheduleCard.setOnClickListener {
                try {
                    startActivity(Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS, Uri.parse("package:$packageName")))
                } catch (_: Exception) {
                    try {
                        startActivity(Intent(Settings.ACTION_IGNORE_BATTERY_OPTIMIZATION_SETTINGS))
                    } catch (_: Exception) {}
                }
            }
        } else {
            tvScheduleCard.text = "Jadwal Sinkronisasi Otomatis:\n• Pukul 07:00, 07:30, 08:15 Pagi & 19:00 Sore setiap hari\n• Jika HP offline saat jadwal tiba, data di-pending & otomatis terkirim begitu internet aktif\n• Penghemat baterai tidak dibatasi & cadangan tiap 1 jam aktif"
            tvScheduleCard.setOnClickListener(null)
        }
    }

    override fun onResume() {
        super.onResume()
        SyncScheduler.scheduleDailyAlarms(this)
        refreshScheduleBanner()
        val prefs = getSharedPreferences(SleepSyncWorker.PREFS_NAME, Context.MODE_PRIVATE)
        val latestStatus = prefs.getString("last_sync_status", null)
        if (!latestStatus.isNullOrEmpty() && ::tvStatus.isInitialized) {
            tvStatus.text = "Status Terakhir:\n$latestStatus"
        }
        val pending = pendingApkFile
        if (pending != null && pending.exists() && Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            if (packageManager.canRequestPackageInstalls()) {
                pendingApkFile = null
                installApkFile(pending)
            }
        }
        if (prefs.getBoolean("pending_auto_sync", false) &&
            !prefs.getString("nik", "").isNullOrBlank() &&
            SyncScheduler.isNetworkAvailable(this)
        ) {
            runForegroundSyncNow()
        }
        registerNetworkFlushCallback()
        startForegroundUpdateMonitor()
    }

    override fun onPause() {
        super.onPause()
        unregisterNetworkFlushCallback()
        updatePollJob?.cancel()
        updatePollJob = null
    }

    private fun registerNetworkFlushCallback() {
        if (networkCallback != null) return
        val cm = getSystemService(Context.CONNECTIVITY_SERVICE) as? ConnectivityManager ?: return
        val cb = object : ConnectivityManager.NetworkCallback() {
            override fun onAvailable(network: Network) {
                val prefs = getSharedPreferences(SleepSyncWorker.PREFS_NAME, Context.MODE_PRIVATE)
                val shouldFlushSync = prefs.getBoolean("pending_auto_sync", false) && !prefs.getString("nik", "").isNullOrBlank()
                runOnUiThread {
                    checkForAppUpdate()
                    if (shouldFlushSync) {
                        runForegroundSyncNow()
                    }
                }
            }
        }
        try {
            cm.registerDefaultNetworkCallback(cb)
            networkCallback = cb
        } catch (_: Exception) {
        }
    }

    private fun unregisterNetworkFlushCallback() {
        val cb = networkCallback ?: return
        networkCallback = null
        val cm = getSystemService(Context.CONNECTIVITY_SERVICE) as? ConnectivityManager ?: return
        try {
            cm.unregisterNetworkCallback(cb)
        } catch (_: Exception) {
        }
    }

    private fun startForegroundUpdateMonitor() {
        updatePollJob?.cancel()
        updatePollJob = lifecycleScope.launch {
            while (isActive) {
                checkForAppUpdate()
                delay(8_000L)
            }
        }
    }

    private fun checkForAppUpdate() {
        lifecycleScope.launch {
            try {
                val (deviceId, _, _) = SleepSyncWorker.getDeviceIdentity(this@MainActivity)
                val checkUrl = SleepSyncWorker.VERSION_URL + "&device_id=" + Uri.encode(deviceId)
                val respText = withContext(Dispatchers.IO) {
                    val conn = (URL(checkUrl).openConnection() as HttpURLConnection).apply {
                        requestMethod = "GET"
                        connectTimeout = 8000
                        readTimeout = 8000
                    }
                    conn.inputStream.bufferedReader().readText()
                }
                val json = JSONObject(respText)
                if (!json.optBoolean("success", false)) return@launch

                if (json.has("device_locked")) {
                    val serverLocked = json.optBoolean("device_locked", false)
                    val prefs = getSharedPreferences(SleepSyncWorker.PREFS_NAME, Context.MODE_PRIVATE)
                    val prevLocked = prefs.getBoolean("device_locked", false)
                    if (prevLocked != serverLocked) {
                        prefs.edit().putBoolean("device_locked", serverLocked).apply()
                    }
                    applyDeviceLockUi(serverLocked)
                    if (::tvDriverCard.isInitialized && tvDriverCard.visibility == View.VISIBLE) {
                        val txt = tvDriverCard.text.toString()
                        val updatedTxt = txt
                            .replace("Driver Terverifikasi • Terkunci ke Perangkat:", if (serverLocked) "Driver Terverifikasi • Terkunci ke Perangkat:" else "Driver Terverifikasi • Kunci Terbuka:")
                            .replace("Driver Terverifikasi • Kunci Terbuka:", if (serverLocked) "Driver Terverifikasi • Terkunci ke Perangkat:" else "Driver Terverifikasi • Kunci Terbuka:")
                            .replace("Driver Terverifikasi:", if (serverLocked) "Driver Terverifikasi • Terkunci ke Perangkat:" else "Driver Terverifikasi • Kunci Terbuka:")
                        if (updatedTxt != txt) tvDriverCard.text = updatedTxt
                    }
                }

                val latestCode = json.optInt("version_code", BuildConfig.VERSION_CODE)
                val latestName = json.optString("version_name", BuildConfig.VERSION_NAME)
                val apkUrl     = json.optString("apk_url", "")
                val changelog  = json.optString("changelog", "Tersedia pembaruan aplikasi.")
                val logoUrl    = json.optString("company_logo_url", "").trim()

                syncCompanyLogoIfChanged(logoUrl)

                if (latestCode > BuildConfig.VERSION_CODE && apkUrl.isNotEmpty()) {
                    tvUpdateBanner.visibility = View.VISIBLE
                    tvUpdateBanner.text = "Tersedia versi baru v$latestName! Ketuk di sini untuk update langsung."
                    tvUpdateBanner.setOnClickListener {
                        showUpdateDialog(latestName, changelog, apkUrl)
                    }
                    if (latestCode > lastPromptedVersionCode && activeUpdateDialog?.isShowing != true) {
                        lastPromptedVersionCode = latestCode
                        showUpdateDialog(latestName, changelog, apkUrl)
                    }
                }
            } catch (_: Exception) {
                // Abaikan jika offline saat mengecek update
            }
        }
    }

    private fun loadCachedCompanyLogo() {
        val logoFile = File(filesDir, "company_logo.img")
        if (logoFile.exists() && logoFile.length() > 0L) {
            val bmp = BitmapFactory.decodeFile(logoFile.absolutePath)
            if (bmp != null) {
                ivCompanyLogo.setImageBitmap(bmp)
                ivCompanyLogo.visibility = View.VISIBLE
                tvLogoFallback.visibility = View.GONE
            }
        }
    }

    private fun syncCompanyLogoIfChanged(logoUrl: String) {
        val prefs = getSharedPreferences(SleepSyncWorker.PREFS_NAME, Context.MODE_PRIVATE)
        val cachedUrl = prefs.getString("cached_logo_url", "") ?: ""
        val logoFile = File(filesDir, "company_logo.img")

        if (logoUrl.isEmpty()) {
            if (logoFile.exists()) logoFile.delete()
            prefs.edit().remove("cached_logo_url").apply()
            ivCompanyLogo.visibility = View.GONE
            tvLogoFallback.visibility = View.VISIBLE
            return
        }

        if (logoUrl == cachedUrl && logoFile.exists() && logoFile.length() > 0L) {
            return
        }

        lifecycleScope.launch {
            try {
                val bytes = withContext(Dispatchers.IO) {
                    val conn = (URL(logoUrl).openConnection() as HttpURLConnection).apply {
                        connectTimeout = 8000
                        readTimeout = 8000
                    }
                    if (conn.responseCode in 200..299) {
                        conn.inputStream.use { it.readBytes() }
                    } else null
                } ?: return@launch

                val bmp = BitmapFactory.decodeByteArray(bytes, 0, bytes.size) ?: return@launch
                withContext(Dispatchers.IO) {
                    logoFile.writeBytes(bytes)
                }
                prefs.edit().putString("cached_logo_url", logoUrl).apply()
                ivCompanyLogo.setImageBitmap(bmp)
                ivCompanyLogo.visibility = View.VISIBLE
                tvLogoFallback.visibility = View.GONE
            } catch (_: Exception) {
                // Abaikan jika gagal unduh logo
            }
        }
    }

    private fun showUpdateDialog(versionName: String, changelog: String, apkUrl: String) {
        val card = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            background = GradientDrawable().apply {
                setColor(Color.WHITE)
                cornerRadius = 36f
            }
            clipToOutline = true
        }

        val headerBox = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(44, 38, 44, 34)
            background = GradientDrawable(
                GradientDrawable.Orientation.TL_BR,
                intArrayOf(Color.parseColor("#0F172A"), Color.parseColor("#1E3A8A"))
            )
        }
        val badge = TextView(this).apply {
            text = "PEMBARUAN APLIKASI"
            textSize = 10.5f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.parseColor("#93C5FD"))
            letterSpacing = 0.08f
        }
        val title = TextView(this).apply {
            text = "Versi Baru v$versionName Tersedia"
            textSize = 18.5f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.WHITE)
            setPadding(0, 6, 0, 0)
        }
        headerBox.addView(badge)
        headerBox.addView(title)

        val bodyBox = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(44, 32, 44, 36)
        }

        // Pill perbandingan versi
        val verRow = LinearLayout(this).apply {
            orientation = LinearLayout.HORIZONTAL
            gravity = Gravity.CENTER_VERTICAL
        }
        val curPill = TextView(this).apply {
            text = "Saat ini: v${BuildConfig.VERSION_NAME}"
            textSize = 12f
            setTextColor(Color.parseColor("#475569"))
            setPadding(22, 10, 22, 10)
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#F1F5F9"))
                cornerRadius = 50f
            }
        }
        val arrowTxt = TextView(this).apply {
            text = "  ->  "
            textSize = 13f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.parseColor("#64748B"))
        }
        val newPill = TextView(this).apply {
            text = "Terbaru: v$versionName"
            textSize = 12f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.parseColor("#065F46"))
            setPadding(22, 10, 22, 10)
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#D1FAE5"))
                cornerRadius = 50f
            }
        }
        verRow.addView(curPill)
        verRow.addView(arrowTxt)
        verRow.addView(newPill)

        val changelogBox = TextView(this).apply {
            text = changelog
            textSize = 13f
            setTextColor(Color.parseColor("#334155"))
            setPadding(28, 22, 28, 22)
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#F8FAFC"))
                cornerRadius = 20f
                setStroke(2, Color.parseColor("#E2E8F0"))
            }
        }

        val progressWrap = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            visibility = View.GONE
            setPadding(0, 20, 0, 0)
        }
        val progressBar = ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal).apply {
            max = 100
            progress = 0
        }
        val progressText = TextView(this).apply {
            text = "Menyiapkan unduhan..."
            textSize = 12f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.parseColor("#2563EB"))
            setPadding(0, 8, 0, 0)
        }
        progressWrap.addView(progressBar)
        progressWrap.addView(progressText)

        val btnRow = LinearLayout(this).apply {
            orientation = LinearLayout.HORIZONTAL
            gravity = Gravity.END
            setPadding(0, 28, 0, 0)
        }
        val btnLater = Button(this).apply {
            text = "Nanti"
            isAllCaps = false
            textSize = 13.5f
            setTextColor(Color.parseColor("#475569"))
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#F1F5F9"))
                cornerRadius = 50f
            }
            setPadding(36, 16, 36, 16)
        }
        val btnSpacer = View(this).apply {
            layoutParams = LinearLayout.LayoutParams(18, 1)
        }
        val btnUpdate = Button(this).apply {
            text = "Update Sekarang"
            isAllCaps = false
            textSize = 13.5f
            setTypeface(null, Typeface.BOLD)
            setTextColor(Color.WHITE)
            background = GradientDrawable().apply {
                setColor(Color.parseColor("#2563EB"))
                cornerRadius = 50f
            }
            setPadding(40, 16, 40, 16)
        }
        btnRow.addView(btnLater)
        btnRow.addView(btnSpacer)
        btnRow.addView(btnUpdate)

        val bodySpacer = View(this).apply {
            layoutParams = LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, 22)
        }

        bodyBox.addView(verRow)
        bodyBox.addView(bodySpacer)
        bodyBox.addView(changelogBox)
        bodyBox.addView(progressWrap)
        bodyBox.addView(btnRow)

        card.addView(headerBox)
        card.addView(bodyBox)

        val dialog = AlertDialog.Builder(this)
            .setView(card)
            .setCancelable(true)
            .create()
        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))
        activeUpdateDialog = dialog
        dialog.show()

        btnLater.setOnClickListener { dialog.dismiss() }
        btnUpdate.setOnClickListener {
            btnUpdate.isEnabled = false
            btnLater.isEnabled = false
            btnUpdate.text = "Mengunduh..."
            progressWrap.visibility = View.VISIBLE
            downloadAndInstallApk(apkUrl, versionName, progressBar, progressText, dialog)
        }
    }

    private fun downloadAndInstallApk(
        apkUrl: String,
        versionName: String,
        progressBar: ProgressBar? = null,
        progressText: TextView? = null,
        dialog: AlertDialog? = null
    ) {
        tvUpdateBanner.visibility = View.VISIBLE
        tvUpdateBanner.text = "Mengunduh pembaruan v$versionName... 0%"

        lifecycleScope.launch {
            try {
                val outFile = File(cacheDir, "BMCFatigueSync-v$versionName.apk")
                withContext(Dispatchers.IO) {
                    val conn = (URL(apkUrl).openConnection() as HttpURLConnection).apply {
                        connectTimeout = 15000
                        readTimeout = 30000
                        instanceFollowRedirects = true
                    }
                    val totalSize = conn.contentLength
                    conn.inputStream.use { input ->
                        FileOutputStream(outFile).use { output ->
                            val buffer = ByteArray(8192)
                            var downloaded = 0L
                            var bytesRead: Int
                            while (input.read(buffer).also { bytesRead = it } != -1) {
                                output.write(buffer, 0, bytesRead)
                                downloaded += bytesRead
                                if (totalSize > 0) {
                                    val pct = ((downloaded * 100) / totalSize).toInt()
                                    withContext(Dispatchers.Main) {
                                        tvUpdateBanner.text = "Mengunduh pembaruan v$versionName... $pct%"
                                        progressBar?.progress = pct
                                        progressText?.text = "Mengunduh pembaruan... $pct%"
                                    }
                                }
                            }
                        }
                    }
                }

                dialog?.dismiss()
                tvUpdateBanner.text = "Unduhan selesai. Membuka pemasang aplikasi..."
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O && !packageManager.canRequestPackageInstalls()) {
                    pendingApkFile = outFile
                    AlertDialog.Builder(this@MainActivity)
                        .setTitle("Izinkan Pemasangan Aplikasi")
                        .setMessage("Aktifkan izin 'Install unknown apps' untuk BMC Fatigue Sync agar pembaruan dapat langsung dipasang.")
                        .setPositiveButton("Buka Pengaturan") { _, _ ->
                            val intent = Intent(Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES).apply {
                                data = Uri.parse("package:$packageName")
                            }
                            startActivity(intent)
                        }
                        .setNegativeButton("Batal", null)
                        .show()
                } else {
                    installApkFile(outFile)
                }
            } catch (e: Exception) {
                tvUpdateBanner.text = "Gagal mengunduh update: ${e.message}. Ketuk untuk coba lagi."
            }
        }
    }

    private fun installApkFile(apkFile: File) {
        val uri = FileProvider.getUriForFile(this, "$packageName.fileprovider", apkFile)
        val intent = Intent(Intent.ACTION_VIEW).apply {
            setDataAndType(uri, "application/vnd.android.package-archive")
            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
        }
        startActivity(intent)
    }

    private fun isOnline(): Boolean {
        return try {
            val cm = getSystemService(Context.CONNECTIVITY_SERVICE) as android.net.ConnectivityManager
            val net = cm.activeNetwork ?: return false
            val caps = cm.getNetworkCapabilities(net) ?: return false
            caps.hasCapability(android.net.NetworkCapabilities.NET_CAPABILITY_INTERNET)
        } catch (_: Exception) {
            true
        }
    }

    private suspend fun verifyNikOnServer(nik: String, explicitVerify: Boolean = false): Boolean {
        if (!isOnline()) {
            tvStatus.text = "Mode offline: tidak ada koneksi internet. Data akan disinkronkan otomatis saat terhubung."
            tvStatus.setTextColor(Color.parseColor("#D97706"))
            return false
        }

        tvStatus.text = "Memverifikasi NIK ke server OHS Portal..."
        tvStatus.setTextColor(Color.parseColor("#1E3A8A"))

        return try {
            val (deviceId, deviceName, appVer) = SleepSyncWorker.getDeviceIdentity(this)
            val payload = JSONObject().apply {
                put("nik", nik)
                put("device_id", deviceId)
                put("device_name", deviceName)
                put("app_version", appVer)
                put("explicit_verify", explicitVerify)
            }
            val (code, respText) = withContext(Dispatchers.IO) {
                SleepSyncWorker.postJsonRaw(SleepSyncWorker.VERIFY_URL, null, payload.toString())
            }

            val json = JSONObject(respText)
            if (json.optBoolean("success", false)) {
                val drv = json.optJSONObject("driver")
                val officialNik = drv?.optString("nik", nik) ?: nik
                val locked = json.optBoolean("is_locked", false)
                getSharedPreferences(SleepSyncWorker.PREFS_NAME, Context.MODE_PRIVATE)
                    .edit()
                    .putString("nik", officialNik)
                    .putBoolean("device_locked", locked)
                    .apply()

                applyDeviceLockUi(locked)
                etNik.setText(officialNik)

                tvDriverCard.visibility = View.VISIBLE
                tvDriverCard.text = "Driver Terverifikasi${if (locked) " • Terkunci ke Perangkat" else ""}:\n" +
                    "Nama: ${drv?.optString("nama_lengkap")}\n" +
                    "NIK: $officialNik\n" +
                    "Perusahaan: ${drv?.optString("perusahaan")} | Dept: ${drv?.optString("departemen")}"

                val lastSync = getSharedPreferences(SleepSyncWorker.PREFS_NAME, Context.MODE_PRIVATE)
                    .getString("last_sync_status", "Jadwal otomatis 07:00 & 19:00 aktif.")
                tvStatus.text = "Status Terakhir:\n$lastSync"
                tvStatus.setTextColor(Color.parseColor("#059669"))
                true
            } else {
                val locked = json.optBoolean("is_locked", false)
                if (locked) {
                    getSharedPreferences(SleepSyncWorker.PREFS_NAME, Context.MODE_PRIVATE)
                        .edit().putBoolean("device_locked", true).apply()
                    applyDeviceLockUi(true)
                }
                tvDriverCard.visibility = View.GONE
                tvStatus.text = "Verifikasi gagal ($code): ${json.optString("message", respText)}"
                tvStatus.setTextColor(Color.parseColor("#DC2626"))
                false
            }
        } catch (e: Exception) {
            tvStatus.text = "Tidak dapat terhubung ke server (${e.javaClass.simpleName}). Sinkronisasi menunggu koneksi."
            tvStatus.setTextColor(Color.parseColor("#D97706"))
            false
        }
    }

    private fun applyDeviceLockUi(locked: Boolean) {
        if (!::etNik.isInitialized || !::btnVerify.isInitialized) return
        val d = resources.displayMetrics.density
        etNik.isEnabled = !locked
        etNik.isFocusable = !locked
        etNik.isFocusableInTouchMode = !locked
        etNik.background = GradientDrawable().apply {
            setColor(Color.parseColor(if (locked) "#E2E8F0" else "#F8FAFC"))
            cornerRadius = 10f * d
            setStroke((1f * d).toInt().coerceAtLeast(1), Color.parseColor("#CBD5E1"))
        }
        btnVerify.isEnabled = !locked
        btnVerify.text = if (locked) "Terkunci" else "Verifikasi"
        btnVerify.background = GradientDrawable().apply {
            setColor(Color.parseColor(if (locked) "#64748B" else "#1E3A8A"))
            cornerRadius = 10f * d
        }
    }

    private fun showAllPermissionsDialog() {
        lifecycleScope.launch {
            val sdkOk = HealthConnectClient.getSdkStatus(this@MainActivity) == HealthConnectClient.SDK_AVAILABLE
            val granted = if (sdkOk && ::healthConnectClient.isInitialized) {
                try {
                    withContext(Dispatchers.IO) {
                        healthConnectClient.permissionController.getGrantedPermissions()
                    }
                } catch (_: Exception) {
                    emptySet()
                }
            } else {
                emptySet()
            }

            val hasSleepPerm = granted.contains(coreSleepPermission)
            val hasBgHcPerm = granted.contains(HealthPermission.PERMISSION_READ_HEALTH_DATA_IN_BACKGROUND)

            val am = getSystemService(Context.ALARM_SERVICE) as android.app.AlarmManager
            val hasExactAlarm = Build.VERSION.SDK_INT < Build.VERSION_CODES.S || am.canScheduleExactAlarms()

            val pm = getSystemService(Context.POWER_SERVICE) as android.os.PowerManager
            val hasBatteryUnrestricted = pm.isIgnoringBatteryOptimizations(packageName)

            val hasInstallApk = Build.VERSION.SDK_INT < Build.VERSION_CODES.O || packageManager.canRequestPackageInstalls()

            data class PermItem(val title: String, val ok: Boolean, val fixAction: (() -> Unit)? = null)

            val items = listOf(
                PermItem("Health Connect Terpasang", sdkOk) {
                    if (sdkOk) {
                        val candidates = listOf(
                            "android.health.connect.action.HEALTH_HOME_SETTINGS",
                            "androidx.health.ACTION_HEALTH_CONNECT_SETTINGS"
                        )
                        for (action in candidates) {
                            try {
                                startActivity(Intent(action))
                                break
                            } catch (_: Exception) {}
                        }
                    } else {
                        try {
                            startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("market://details?id=com.google.android.apps.healthdata")))
                        } catch (_: Exception) {}
                    }
                },
                PermItem("Baca Data Tidur (HC)", hasSleepPerm) {
                    if (!hasSleepPerm && ::healthConnectClient.isInitialized) {
                        requestPermissionLauncher.launch(requiredPermissions)
                    } else {
                        val candidates = listOf(
                            Intent("android.health.connect.action.MANAGE_HEALTH_PERMISSIONS").putExtra(Intent.EXTRA_PACKAGE_NAME, packageName),
                            Intent("android.health.connect.action.HEALTH_HOME_SETTINGS"),
                            Intent("androidx.health.ACTION_HEALTH_CONNECT_SETTINGS")
                        )
                        for (it in candidates) {
                            try {
                                startActivity(it)
                                break
                            } catch (_: Exception) {}
                        }
                    }
                },
                PermItem("Baca di Latar Belakang (HC)", hasBgHcPerm) {
                    if (!hasBgHcPerm && ::healthConnectClient.isInitialized) {
                        requestPermissionLauncher.launch(requiredPermissions)
                    } else {
                        val candidates = listOf(
                            Intent("android.health.connect.action.MANAGE_HEALTH_PERMISSIONS").putExtra(Intent.EXTRA_PACKAGE_NAME, packageName),
                            Intent("android.health.connect.action.HEALTH_HOME_SETTINGS"),
                            Intent("androidx.health.ACTION_HEALTH_CONNECT_SETTINGS")
                        )
                        for (it in candidates) {
                            try {
                                startActivity(it)
                                break
                            } catch (_: Exception) {}
                        }
                    }
                },
                PermItem("Alarm Tepat Waktu", hasExactAlarm) {
                    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                        try {
                            startActivity(Intent(Settings.ACTION_REQUEST_SCHEDULE_EXACT_ALARM, Uri.parse("package:$packageName")))
                        } catch (_: Exception) {
                            try { startActivity(Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, Uri.parse("package:$packageName"))) } catch (_: Exception) {}
                        }
                    } else {
                        try { startActivity(Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, Uri.parse("package:$packageName"))) } catch (_: Exception) {}
                    }
                },
                PermItem("Baterai Tidak Dibatasi", hasBatteryUnrestricted) {
                    if (!hasBatteryUnrestricted) {
                        try {
                            startActivity(Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS, Uri.parse("package:$packageName")))
                        } catch (_: Exception) {
                            try { startActivity(Intent(Settings.ACTION_IGNORE_BATTERY_OPTIMIZATION_SETTINGS)) } catch (_: Exception) {}
                        }
                    } else {
                        try {
                            startActivity(Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, Uri.parse("package:$packageName")))
                        } catch (_: Exception) {
                            try { startActivity(Intent(Settings.ACTION_IGNORE_BATTERY_OPTIMIZATION_SETTINGS)) } catch (_: Exception) {}
                        }
                    }
                },
                PermItem("Pasang Update Aplikasi", hasInstallApk) {
                    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                        try {
                            startActivity(Intent(Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES, Uri.parse("package:$packageName")))
                        } catch (_: Exception) {
                            try { startActivity(Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, Uri.parse("package:$packageName"))) } catch (_: Exception) {}
                        }
                    } else {
                        try { startActivity(Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, Uri.parse("package:$packageName"))) } catch (_: Exception) {}
                    }
                }
            )

            val activeCount = items.count { it.ok }
            val allOk = activeCount == items.size
            val d = resources.displayMetrics.density
            fun dp(v: Int) = (v * d).toInt()

            val dialogCard = LinearLayout(this@MainActivity).apply {
                orientation = LinearLayout.VERTICAL
                background = GradientDrawable().apply {
                    setColor(Color.WHITE)
                    cornerRadius = 16f * d
                }
                clipToOutline = true
            }

            // Header gradient brand
            val headerBox = LinearLayout(this@MainActivity).apply {
                orientation = LinearLayout.VERTICAL
                setPadding(dp(18), dp(16), dp(18), dp(14))
                background = GradientDrawable(
                    GradientDrawable.Orientation.TL_BR,
                    intArrayOf(Color.parseColor("#0F172A"), Color.parseColor("#1E3A8A"))
                ).apply {
                    cornerRadii = floatArrayOf(16f * d, 16f * d, 16f * d, 16f * d, 0f, 0f, 0f, 0f)
                }
            }
            headerBox.addView(TextView(this@MainActivity).apply {
                text = "Status Izin Aplikasi"
                textSize = 16f
                setTypeface(null, Typeface.BOLD)
                setTextColor(Color.WHITE)
            })
            headerBox.addView(TextView(this@MainActivity).apply {
                text = "$activeCount/${items.size} izin aktif • Ketuk item untuk buka pengaturan"
                textSize = 12f
                setTextColor(Color.parseColor("#CBD5E1"))
                setPadding(0, dp(3), 0, 0)
            })

            val bodyBox = LinearLayout(this@MainActivity).apply {
                orientation = LinearLayout.VERTICAL
                setPadding(dp(16), dp(14), dp(16), dp(16))
            }

            var dialogRef: AlertDialog? = null

            items.forEachIndexed { idx, item ->
                val row = LinearLayout(this@MainActivity).apply {
                    orientation = LinearLayout.HORIZONTAL
                    gravity = Gravity.CENTER_VERTICAL
                    setPadding(dp(12), dp(10), dp(12), dp(10))
                    background = GradientDrawable().apply {
                        setColor(Color.parseColor(if (item.ok) "#ECFDF5" else "#FEF2F2"))
                        cornerRadius = 10f * d
                        setStroke(dp(1), Color.parseColor(if (item.ok) "#A7F3D0" else "#FECACA"))
                    }
                    layoutParams = LinearLayout.LayoutParams(
                        LinearLayout.LayoutParams.MATCH_PARENT,
                        LinearLayout.LayoutParams.WRAP_CONTENT
                    ).apply {
                        if (idx < items.lastIndex) bottomMargin = dp(8)
                    }
                    if (item.fixAction != null) {
                        setOnClickListener {
                            dialogRef?.dismiss()
                            item.fixAction.invoke()
                        }
                    }
                }

                row.addView(TextView(this@MainActivity).apply {
                    text = item.title
                    textSize = 13f
                    setTypeface(null, Typeface.BOLD)
                    setTextColor(Color.parseColor("#0F172A"))
                    layoutParams = LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).apply {
                        marginEnd = dp(8)
                    }
                })

                row.addView(TextView(this@MainActivity).apply {
                    text = if (item.ok) "AKTIF" else "PERLU IZIN"
                    textSize = 10.5f
                    setTypeface(null, Typeface.BOLD)
                    setTextColor(Color.WHITE)
                    setPadding(dp(8), dp(4), dp(8), dp(4))
                    background = GradientDrawable().apply {
                        setColor(Color.parseColor(if (item.ok) "#059669" else "#DC2626"))
                        cornerRadius = 999f * d
                    }
                })

                bodyBox.addView(row)
            }

            val btnRow = LinearLayout(this@MainActivity).apply {
                orientation = LinearLayout.HORIZONTAL
                layoutParams = LinearLayout.LayoutParams(
                    LinearLayout.LayoutParams.MATCH_PARENT,
                    LinearLayout.LayoutParams.WRAP_CONTENT
                ).apply {
                    topMargin = dp(10)
                }
            }

            val firstMissing = items.firstOrNull { !it.ok }
            if (firstMissing?.fixAction != null) {
                btnRow.addView(Button(this@MainActivity).apply {
                    text = "Tutup"
                    isAllCaps = false
                    textSize = 13f
                    setTypeface(null, Typeface.BOLD)
                    setTextColor(Color.parseColor("#334155"))
                    minHeight = 0
                    minimumHeight = 0
                    stateListAnimator = null
                    background = GradientDrawable().apply {
                        setColor(Color.parseColor("#F1F5F9"))
                        cornerRadius = 10f * d
                    }
                    layoutParams = LinearLayout.LayoutParams(0, dp(40), 1f).apply {
                        marginEnd = dp(6)
                    }
                    setOnClickListener { dialogRef?.dismiss() }
                })
                btnRow.addView(Button(this@MainActivity).apply {
                    text = "Aktifkan Izin"
                    isAllCaps = false
                    textSize = 13f
                    setTypeface(null, Typeface.BOLD)
                    setTextColor(Color.WHITE)
                    minHeight = 0
                    minimumHeight = 0
                    stateListAnimator = null
                    background = GradientDrawable().apply {
                        setColor(Color.parseColor("#1E3A8A"))
                        cornerRadius = 10f * d
                    }
                    layoutParams = LinearLayout.LayoutParams(0, dp(40), 1.3f).apply {
                        marginStart = dp(6)
                    }
                    setOnClickListener {
                        dialogRef?.dismiss()
                        firstMissing.fixAction.invoke()
                    }
                })
            } else {
                btnRow.addView(Button(this@MainActivity).apply {
                    text = "Tutup"
                    isAllCaps = false
                    textSize = 13f
                    setTypeface(null, Typeface.BOLD)
                    setTextColor(Color.WHITE)
                    minHeight = 0
                    minimumHeight = 0
                    stateListAnimator = null
                    background = GradientDrawable().apply {
                        setColor(Color.parseColor("#059669"))
                        cornerRadius = 10f * d
                    }
                    layoutParams = LinearLayout.LayoutParams(
                        LinearLayout.LayoutParams.MATCH_PARENT,
                        dp(40)
                    )
                    setOnClickListener { dialogRef?.dismiss() }
                })
            }

            bodyBox.addView(btnRow)
            dialogCard.addView(headerBox)
            dialogCard.addView(bodyBox)

            val dialog = AlertDialog.Builder(this@MainActivity)
                .setView(dialogCard)
                .create()
            dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))
            dialogRef = dialog
            dialog.show()
        }
    }
}
