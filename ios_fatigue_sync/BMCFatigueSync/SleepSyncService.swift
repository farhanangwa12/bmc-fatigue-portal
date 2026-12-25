import Foundation
import HealthKit
import UIKit
import BackgroundTasks

struct SleepSessionBlock {
    let startDate: Date
    let endDate: Date

    var durationMinutes: Int {
        Int(endDate.timeIntervalSince(startDate) / 60.0)
    }
}

@MainActor
final class SleepSyncService: ObservableObject {
    static let defaultBaseURL = "https://scholar-usr-removing-orbit.trycloudflare.com/app/index.php"
    static let appVersion = "1.3.0"

    private let healthStore = HKHealthStore()
    private let defaults = UserDefaults.standard

    @Published var baseURL: String
    @Published var nik: String
    @Published var driverName: String
    @Published var driverCompany: String
    @Published var driverDepartment: String
    @Published var statusMessage: String
    @Published var isStatusError: Bool = false
    @Published var isBusy: Bool = false
    @Published var isHealthAuthorized: Bool = false

    init() {
        self.baseURL = defaults.string(forKey: "bmc_base_url") ?? Self.defaultBaseURL
        self.nik = defaults.string(forKey: "bmc_nik") ?? ""
        self.driverName = defaults.string(forKey: "bmc_driver_name") ?? ""
        self.driverCompany = defaults.string(forKey: "bmc_driver_company") ?? ""
        self.driverDepartment = defaults.string(forKey: "bmc_driver_dept") ?? ""
        self.statusMessage = defaults.string(forKey: "bmc_last_status") ?? "Siap melakukan sinkronisasi data tidur Apple Health."
    }

    static func scheduleBackgroundRefresh() {
        let request = BGAppRefreshTaskRequest(identifier: "com.bmcproject.fatiguesync.refresh")
        request.earliestBeginDate = Date(timeIntervalSinceNow: 60 * 60)
        try? BGTaskScheduler.shared.submit(request)
    }

    func saveBaseURL(_ url: String) {
        let trimmed = url.trimmingCharacters(in: .whitespacesAndNewlines)
        if !trimmed.isEmpty {
            baseURL = trimmed
            defaults.set(trimmed, forKey: "bmc_base_url")
        }
    }

    private func deviceIdentity() -> (id: String, name: String, version: String) {
        let id = UIDevice.current.identifierForVendor?.uuidString ?? "unknown-ios"
        let name = "Apple \(UIDevice.current.model) (iOS \(UIDevice.current.systemVersion))"
        return (id, name, Self.appVersion)
    }

    private func nowTimestamp() -> String {
        let fmt = DateFormatter()
        fmt.dateFormat = "dd/MM/yyyy HH:mm"
        return fmt.string(from: Date())
    }

    private func updateStatus(_ text: String, isError: Bool = false) {
        statusMessage = text
        isStatusError = isError
        defaults.set(text, forKey: "bmc_last_status")
    }

    func requestHealthAuthorization() async {
        guard HKHealthStore.isHealthDataAvailable() else {
            updateStatus("Apple Health tidak tersedia di perangkat ini.", isError: true)
            return
        }
        guard let sleepType = HKObjectType.categoryType(forIdentifier: .sleepAnalysis) else {
            updateStatus("Tipe data Tidur HealthKit tidak tersedia.", isError: true)
            return
        }

        do {
            try await healthStore.requestAuthorization(toShare: [], read: [sleepType])
            isHealthAuthorized = true
            updateStatus("Izin baca data Tidur Apple Health aktif.", isError: false)
        } catch {
            updateStatus("Gagal meminta izin Apple Health: \(error.localizedDescription)", isError: true)
        }
    }

    func verifyDriver() async -> Bool {
        let trimmedNik = nik.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !trimmedNik.isEmpty else {
            updateStatus("Masukkan NIK / Mine Permit ID terlebih dahulu.", isError: true)
            return false
        }

        isBusy = true
        defer { isBusy = false }

        let (deviceId, deviceName, appVer) = deviceIdentity()
        let verifyURL = "\(baseURL)?url=sleeptime/apiVerifyDriver"
        let payload: [String: Any] = [
            "nik": trimmedNik,
            "device_id": deviceId,
            "device_name": deviceName,
            "app_version": appVer
        ]

        do {
            let (_, json) = try await postJSON(urlString: verifyURL, token: nil, payload: payload)
            guard (json["success"] as? Bool) == true else {
                let msg = json["message"] as? String ?? "NIK tidak ditemukan."
                updateStatus("\(nowTimestamp()) — Gagal verifikasi NIK: \(msg)", isError: true)
                return false
            }

            let drv = json["driver"] as? [String: Any]
            let officialNik = drv?["nik"] as? String ?? trimmedNik
            let name = drv?["nama_lengkap"] as? String ?? "-"
            let company = drv?["perusahaan"] as? String ?? "BMC Project"
            let dept = drv?["departemen"] as? String ?? "-"

            nik = officialNik
            driverName = name
            driverCompany = company
            driverDepartment = dept

            defaults.set(officialNik, forKey: "bmc_nik")
            defaults.set(name, forKey: "bmc_driver_name")
            defaults.set(company, forKey: "bmc_driver_company")
            defaults.set(dept, forKey: "bmc_driver_dept")

            updateStatus("\(nowTimestamp()) — NIK terverifikasi: \(name) (\(company))", isError: false)
            return true
        } catch {
            updateStatus("\(nowTimestamp()) — Gagal menghubungi server: \(error.localizedDescription)", isError: true)
            return false
        }
    }

    @discardableResult
    func performSync(forceBackfill: Bool) async -> Bool {
        let trimmedNik = nik.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !trimmedNik.isEmpty else {
            updateStatus("NIK belum diisi. Verifikasi NIK terlebih dahulu.", isError: true)
            return false
        }

        guard HKHealthStore.isHealthDataAvailable() else {
            updateStatus("Apple Health tidak tersedia di perangkat ini.", isError: true)
            return false
        }

        isBusy = true
        defer { isBusy = false }

        let ts = nowTimestamp()
        let (deviceId, deviceName, appVer) = deviceIdentity()

        do {
            // 1. Verifikasi NIK & ambil token API terbaru
            let verifyURL = "\(baseURL)?url=sleeptime/apiVerifyDriver"
            let verifyPayload: [String: Any] = [
                "nik": trimmedNik,
                "device_id": deviceId,
                "device_name": deviceName,
                "app_version": appVer
            ]
            let (_, verifyJson) = try await postJSON(urlString: verifyURL, token: nil, payload: verifyPayload)
            guard (verifyJson["success"] as? Bool) == true else {
                let msg = verifyJson["message"] as? String ?? "Verifikasi ditolak"
                updateStatus("\(ts) — Gagal verifikasi NIK: \(msg)", isError: true)
                return false
            }

            let token = verifyJson["api_token"] as? String ?? ""
            let drv = verifyJson["driver"] as? [String: Any]
            let officialNik = drv?["nik"] as? String ?? trimmedNik

            // 2. Baca sesi tidur dari Apple HealthKit
            let initialDone = defaults.bool(forKey: "bmc_initial_backfill_done")
            let readHistory = forceBackfill || !initialDone
            let days = readHistory ? 29 : 3

            let sessions = try await fetchMergedSleepSessions(daysBack: days)
            let validSessions = sessions.filter { $0.durationMinutes >= 10 }

            if validSessions.isEmpty {
                updateStatus("\(ts) — Belum ada data tidur di Apple Health (\(days) hari terakhir).", isError: false)
                return true
            }

            // 3. Kelompokkan sesuai periode 18:00 H-1 s/d 18:00 H (identik dengan Android)
            let calendar = Calendar.current
            let dateFmt = DateFormatter()
            dateFmt.dateFormat = "yyyy-MM-dd"
            let timeFmt = DateFormatter()
            timeFmt.dateFormat = "HH:mm"

            var grouped: [String: SleepSessionBlock] = [:]
            for s in validSessions {
                let startComp = calendar.dateComponents([.year, .month, .day, .hour], from: s.startDate)
                let endComp = calendar.dateComponents([.year, .month, .day, .hour], from: s.endDate)
                let startHour = startComp.hour ?? 0
                let endHour = endComp.hour ?? 0
                let sameDay = (startComp.year == endComp.year && startComp.month == endComp.month && startComp.day == endComp.day)

                let baseDate = endHour >= 18
                    ? (calendar.date(byAdding: .day, value: 1, to: s.endDate) ?? s.endDate)
                    : s.endDate
                let tgl = dateFmt.string(from: baseDate)
                let mins = s.durationMinutes

                let isDayWindow = sameDay && (6...17).contains(startHour) && (6...18).contains(endHour)
                let isDayNap = (1...149).contains(mins) && sameDay && (11...14).contains(startHour) && (11...15).contains(endHour)
                let isNightNap = (1...149).contains(mins) && (startHour >= 23 || startHour <= 3) && (endHour >= 23 || endHour <= 4)

                let slot: String
                if isDayNap {
                    slot = "day_nap"
                } else if isNightNap {
                    slot = "night_nap"
                } else if isDayWindow {
                    slot = "day_extra"
                } else {
                    slot = "night_main"
                }

                let key = "\(tgl)|\(slot)"
                if let existing = grouped[key] {
                    if s.durationMinutes > existing.durationMinutes {
                        grouped[key] = s
                    }
                } else {
                    grouped[key] = s
                }
            }

            // 4. Kirim ke server BMC Portal
            let syncURL = "\(baseURL)?url=sleeptime/apiSync"
            var sentCount = 0
            var lastTanggal = "-"
            var lastDurasi = 0.0
            var lastStatus = "-"

            let sortedEntries = grouped.sorted { $0.value.endDate < $1.value.endDate }
            for (key, session) in sortedEntries {
                let tgl = key.components(separatedBy: "|").first ?? dateFmt.string(from: session.endDate)
                let syncPayload: [String: Any] = [
                    "nik": officialNik,
                    "tanggal": tgl,
                    "shift": "-",
                    "no_unit": "",
                    "jam_mulai_tidur": timeFmt.string(from: session.startDate),
                    "jam_bangun": timeFmt.string(from: session.endDate),
                    "sumber": "Apple Health / HealthKit",
                    "device_id": deviceId,
                    "device_name": deviceName,
                    "app_version": appVer
                ]
                let (_, syncJson) = try await postJSON(urlString: syncURL, token: token, payload: syncPayload)
                if (syncJson["success"] as? Bool) == true {
                    sentCount += 1
                    lastTanggal = tgl
                    if let data = syncJson["data"] as? [String: Any] {
                        lastDurasi = data["durasi_tidur"] as? Double ?? 0.0
                        lastStatus = data["status_fit"] as? String ?? "-"
                    }
                }
            }

            if readHistory && sentCount > 0 {
                defaults.set(true, forKey: "bmc_initial_backfill_done")
            }

            let summary = "\(ts) — \(sentCount) data tidur terkirim (Terbaru: \(lastTanggal) • \(String(format: "%.2f", lastDurasi)) Jam • \(lastStatus))"
            updateStatus(summary, isError: false)
            return true
        } catch {
            updateStatus("\(ts) — Gagal sinkronisasi: \(error.localizedDescription)", isError: true)
            return false
        }
    }

    private func fetchMergedSleepSessions(daysBack: Int) async throws -> [SleepSessionBlock] {
        guard let sleepType = HKObjectType.categoryType(forIdentifier: .sleepAnalysis) else {
            return []
        }

        let endDate = Date()
        let startDate = Calendar.current.date(byAdding: .day, value: -daysBack, to: endDate) ?? endDate.addingTimeInterval(-Double(daysBack) * 86400)
        let predicate = HKQuery.predicateForSamples(withStart: startDate, end: endDate, options: .strictStartDate)
        let sort = NSSortDescriptor(key: HKSampleSortIdentifierStartDate, ascending: true)

        let samples: [HKCategorySample] = try await withCheckedThrowingContinuation { continuation in
            let query = HKSampleQuery(
                sampleType: sleepType,
                predicate: predicate,
                limit: HKObjectQueryNoLimit,
                sortDescriptors: [sort]
            ) { _, results, error in
                if let error = error {
                    continuation.resume(throwing: error)
                    return
                }
                let catSamples = (results as? [HKCategorySample]) ?? []
                continuation.resume(returning: catSamples)
            }
            healthStore.execute(query)
        }

        // Filter hanya fase tidur (bukan awake / inBed saja jika ada stage)
        let asleepValues: Set<Int> = [
            HKCategoryValueSleepAnalysis.asleepUnspecified.rawValue,
            HKCategoryValueSleepAnalysis.asleepCore.rawValue,
            HKCategoryValueSleepAnalysis.asleepDeep.rawValue,
            HKCategoryValueSleepAnalysis.asleepREM.rawValue
        ]

        var filtered = samples.filter { asleepValues.contains($0.value) }
        if filtered.isEmpty {
            // Fallback ke inBed jika perangkat hanya mencatat inBed
            filtered = samples.filter { $0.value == HKCategoryValueSleepAnalysis.inBed.rawValue }
        }

        let sorted = filtered.sorted { $0.startDate < $1.startDate }
        var merged: [SleepSessionBlock] = []
        let maxGapSeconds: TimeInterval = 30 * 60

        for item in sorted {
            if let last = merged.last, item.startDate.timeIntervalSince(last.endDate) <= maxGapSeconds {
                let newEnd = max(last.endDate, item.endDate)
                merged[merged.count - 1] = SleepSessionBlock(startDate: last.startDate, endDate: newEnd)
            } else {
                merged.append(SleepSessionBlock(startDate: item.startDate, endDate: item.endDate))
            }
        }
        return merged
    }

    private func postJSON(urlString: String, token: String?, payload: [String: Any]) async throws -> (Int, [String: Any]) {
        guard let url = URL(string: urlString) else {
            throw URLError(.badURL)
        }

        var request = URLRequest(url: url)
        request.httpMethod = "POST"
        request.timeoutInterval = 15
        request.setValue("application/json; charset=UTF-8", forHTTPHeaderField: "Content-Type")
        if let token = token, !token.isEmpty {
            request.setValue(token, forHTTPHeaderField: "X-API-Token")
        }
        request.httpBody = try JSONSerialization.data(withJSONObject: payload, options: [])

        let (data, response) = try await URLSession.shared.data(for: request)
        let statusCode = (response as? HTTPURLResponse)?.statusCode ?? 0
        let jsonObject = (try? JSONSerialization.jsonObject(with: data, options: [])) as? [String: Any] ?? [:]
        return (statusCode, jsonObject)
    }
}
