import SwiftUI
import BackgroundTasks

@main
struct BMCFatigueSyncApp: App {
    @StateObject private var syncService = SleepSyncService()

    init() {
        BGTaskScheduler.shared.register(
            forTaskWithIdentifier: "com.bmcproject.fatiguesync.refresh",
            using: nil
        ) { task in
            guard let refreshTask = task as? BGAppRefreshTask else {
                task.setTaskCompleted(success: false)
                return
            }
            SleepSyncService.scheduleBackgroundRefresh()
            Task {
                let service = await SleepSyncService()
                let ok = await service.performSync(forceBackfill: false)
                refreshTask.setTaskCompleted(success: ok)
            }
        }
    }

    var body: some Scene {
        WindowGroup {
            ContentView()
                .environmentObject(syncService)
                .onAppear {
                    SleepSyncService.scheduleBackgroundRefresh()
                }
        }
    }
}
