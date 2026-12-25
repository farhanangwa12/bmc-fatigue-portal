import SwiftUI

struct ContentView: View {
    @EnvironmentObject var syncService: SleepSyncService
    @State private var showServerConfig = false
    @State private var serverURLDraft = ""

    var body: some View {
        NavigationView {
            ScrollView {
                VStack(spacing: 16) {
                    // Header Brand
                    HStack(spacing: 12) {
                        ZStack {
                            RoundedRectangle(cornerRadius: 10)
                                .fill(
                                    LinearGradient(
                                        colors: [Color(red: 0.06, green: 0.09, blue: 0.16), Color(red: 0.12, green: 0.23, blue: 0.54)],
                                        startPoint: .topLeading,
                                        endPoint: .bottomTrailing
                                    )
                                )
                                .frame(width: 44, height: 44)
                            Text("BMC")
                                .font(.system(size: 13, weight: .bold))
                                .foregroundColor(.white)
                        }

                        VStack(alignment: .leading, spacing: 2) {
                            HStack(spacing: 8) {
                                Text("BMC Fatigue Sync")
                                    .font(.system(size: 18, weight: .bold))
                                    .foregroundColor(Color(red: 0.06, green: 0.09, blue: 0.16))
                                Text("v\(SleepSyncService.appVersion)")
                                    .font(.system(size: 11, weight: .bold))
                                    .foregroundColor(Color(red: 0.11, green: 0.31, blue: 0.85))
                                    .padding(.horizontal, 8)
                                    .padding(.vertical, 2)
                                    .background(Color(red: 0.86, green: 0.92, blue: 1.0))
                                    .cornerRadius(12)
                            }
                            Text("Sinkronisasi Jam Tidur • BMC Portal (iOS)")
                                .font(.system(size: 12))
                                .foregroundColor(.secondary)
                        }
                        Spacer()
                    }
                    .padding(.top, 4)

                    // Main Card
                    VStack(alignment: .leading, spacing: 14) {
                        Text("NIK / Mine Permit ID")
                            .font(.system(size: 13, weight: .semibold))
                            .foregroundColor(.primary)

                        HStack(spacing: 8) {
                            TextField("Masukkan NIK Driver", text: $syncService.nik)
                                .textInputAutocapitalization(.characters)
                                .disableAutocorrection(true)
                                .padding(10)
                                .background(Color(UIColor.secondarySystemBackground))
                                .cornerRadius(10)

                            Button {
                                Task { await syncService.verifyDriver() }
                            } label: {
                                Text("Verifikasi")
                                    .font(.system(size: 13, weight: .bold))
                                    .foregroundColor(.white)
                                    .padding(.horizontal, 14)
                                    .padding(.vertical, 10)
                                    .background(Color(red: 0.12, green: 0.23, blue: 0.54))
                                    .cornerRadius(10)
                            }
                            .disabled(syncService.isBusy)
                        }

                        if !syncService.driverName.isEmpty {
                            VStack(alignment: .leading, spacing: 4) {
                                Text("Driver Terverifikasi")
                                    .font(.system(size: 11, weight: .bold))
                                    .foregroundColor(Color(red: 0.02, green: 0.47, blue: 0.34))
                                Text(syncService.driverName)
                                    .font(.system(size: 15, weight: .bold))
                                Text("\(syncService.driverCompany) • \(syncService.driverDepartment)")
                                    .font(.system(size: 12))
                                    .foregroundColor(.secondary)
                            }
                            .frame(maxWidth: .infinity, alignment: .leading)
                            .padding(12)
                            .background(Color(red: 0.93, green: 0.99, blue: 0.96))
                            .cornerRadius(12)
                        }

                        Divider()

                        Button {
                            Task { await syncService.requestHealthAuthorization() }
                        } label: {
                            HStack {
                                Image(systemName: "heart.text.square.fill")
                                Text("Aktifkan Izin Apple Health (Tidur)")
                                    .fontWeight(.semibold)
                            }
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 12)
                            .background(Color(red: 0.93, green: 0.28, blue: 0.38))
                            .foregroundColor(.white)
                            .cornerRadius(12)
                        }
                        .disabled(syncService.isBusy)

                        HStack(spacing: 10) {
                            Button {
                                Task { await syncService.performSync(forceBackfill: false) }
                            } label: {
                                HStack {
                                    Image(systemName: "arrow.triangle.2.circlepath")
                                    Text("Sinkron Sekarang")
                                        .fontWeight(.semibold)
                                }
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, 12)
                                .background(Color(red: 0.15, green: 0.39, blue: 0.92))
                                .foregroundColor(.white)
                                .cornerRadius(12)
                            }
                            .disabled(syncService.isBusy)

                            Button {
                                Task { await syncService.performSync(forceBackfill: true) }
                            } label: {
                                Text("29 Hari")
                                    .fontWeight(.semibold)
                                    .padding(.horizontal, 14)
                                    .padding(.vertical, 12)
                                    .background(Color(UIColor.secondarySystemBackground))
                                    .foregroundColor(.primary)
                                    .cornerRadius(12)
                            }
                            .disabled(syncService.isBusy)
                        }

                        if syncService.isBusy {
                            HStack(spacing: 8) {
                                ProgressView()
                                Text("Memproses sinkronisasi...")
                                    .font(.system(size: 12))
                                    .foregroundColor(.secondary)
                            }
                        }

                        // Status Box
                        VStack(alignment: .leading, spacing: 4) {
                            Text("Status Terakhir")
                                .font(.system(size: 11, weight: .bold))
                                .foregroundColor(.secondary)
                            Text(syncService.statusMessage)
                                .font(.system(size: 12.5))
                                .foregroundColor(syncService.isStatusError ? .red : Color(red: 0.02, green: 0.37, blue: 0.27))
                        }
                        .frame(maxWidth: .infinity, alignment: .leading)
                        .padding(12)
                        .background(Color(UIColor.secondarySystemBackground))
                        .cornerRadius(12)

                        // Optional Server URL Settings
                        DisclosureGroup("Pengaturan URL Server BMC", isExpanded: $showServerConfig) {
                            VStack(alignment: .leading, spacing: 8) {
                                TextField("https://.../app/index.php", text: $serverURLDraft)
                                    .keyboardType(.URL)
                                    .textInputAutocapitalization(.never)
                                    .disableAutocorrection(true)
                                    .font(.system(size: 12))
                                    .padding(8)
                                    .background(Color(UIColor.secondarySystemBackground))
                                    .cornerRadius(8)
                                Button("Simpan URL Server") {
                                    syncService.saveBaseURL(serverURLDraft)
                                }
                                .font(.system(size: 12, weight: .semibold))
                            }
                            .padding(.top, 6)
                        }
                        .font(.system(size: 12.5, weight: .medium))
                        .foregroundColor(.secondary)
                    }
                    .padding(16)
                    .background(Color(UIColor.systemBackground))
                    .cornerRadius(18)
                    .shadow(color: Color.black.opacity(0.05), radius: 8, x: 0, y: 2)

                    // Footer Credit
                    Text("BMC Project • Base project by Team IT KBU")
                        .font(.system(size: 11.5))
                        .foregroundColor(.secondary)
                        .padding(.top, 4)
                }
                .padding(16)
            }
            .background(Color(UIColor.systemGroupedBackground))
            .navigationBarHidden(true)
            .onAppear {
                serverURLDraft = syncService.baseURL
            }
        }
    }
}
