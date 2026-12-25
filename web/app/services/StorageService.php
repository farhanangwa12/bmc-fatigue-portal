<?php
/**
 * Service terpusat untuk Manajemen Penyimpanan Berkas (Local, OneDrive, SharePoint, Google Drive)
 */
class StorageService {
    private $provider;
    private $config;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Ambil konfigurasi dari database/session jika belum terisi
        if (empty($_SESSION['app_settings']['storage_provider'])) {
            require_once __DIR__ . '/../models/Setting.php';
            Setting::load();
        }

        $settings = $_SESSION['app_settings'] ?? [];
        $this->provider = $settings['storage_provider'] ?? 'local';
        
        $cfg = $settings['storage_config'] ?? [];
        if (is_string($cfg)) {
            $cfg = json_decode($cfg, true) ?? [];
        }
        $this->config = $cfg;
    }

    /**
     * Membersihkan nama folder agar aman digunakan pada sistem berkas dan cloud storage
     */
    public static function sanitizeFolderName($name) {
        $name = trim($name);
        // Ganti karakter ilegal / khusus dengan underscore
        $sanitized = preg_replace('/[^\w\-\.]+/u', '_', $name);
        $sanitized = trim($sanitized, '_');
        return !empty($sanitized) ? $sanitized : 'Form_Uploads';
    }

    /**
     * Mengunggah berkas ke direktori terstruktur berdasarkan modul & judul form
     *
     * @param array $fileArray $_FILES['...']
     * @param string $moduleSubFolder (misal: 'Hazard_Reports', 'Near_Miss_Reports', 'Incident_Reports', 'Safety_Documents', 'Custom_Forms')
     * @param string|null $formTitle Judul formulir khusus (opsional)
     * @param array $allowedExts Ekstensi yang diizinkan
     * @return array ['success' => bool, 'path' => string, 'error' => string|null, 'provider' => string]
     */
    public function storeUpload($fileArray, $moduleSubFolder = 'General', $formTitle = null, $allowedExts = []) {
        if (!isset($fileArray['tmp_name']) || $fileArray['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Berkas tidak valid atau gagal diunggah.'];
        }

        $fileExt = strtolower(pathinfo($fileArray['name'], PATHINFO_EXTENSION));
        if (!empty($allowedExts) && !in_array($fileExt, $allowedExts)) {
            return ['success' => false, 'error' => 'Ekstensi berkas .' . $fileExt . ' tidak diizinkan.'];
        }

        // Blokir ekstensi berbahaya secara mutlak
        $dangerousExts = ['php', 'php3', 'php4', 'php5', 'phtml', 'exe', 'bat', 'sh', 'js', 'html', 'htm'];
        if (in_array($fileExt, $dangerousExts)) {
            return ['success' => false, 'error' => 'Ekstensi berkas tidak diizinkan demi keamanan.'];
        }

        // Validasi MIME type
        $mimeType = mime_content_type($fileArray['tmp_name']);
        $dangerousMimes = ['text/x-php', 'application/x-httpd-php', 'application/x-msdownload', 'application/javascript', 'text/html', 'application/x-sh'];
        if (in_array($mimeType, $dangerousMimes)) {
            return ['success' => false, 'error' => 'Jenis berkas (MIME) tidak diizinkan demi keamanan.'];
        }

        // Tentukan subfolder spesifik berdasarkan modul & judul form
        $subPath = trim($moduleSubFolder, '/\\');
        if ($moduleSubFolder === 'Custom_Forms' && !empty($formTitle)) {
            $safeFormTitle = self::sanitizeFolderName($formTitle);
            $subPath .= '/' . $safeFormTitle;
        }

        // 1. Simpan ke Lokal (Selalu dibuat sebagai basis penyimpanan utama & cadangan cepat)
        $baseUploadDir = __DIR__ . '/../uploads/';
        $targetLocalDir = $baseUploadDir . $subPath . '/';

        if (!is_dir($targetLocalDir)) {
            mkdir($targetLocalDir, 0755, true);
        }

        // Validasi ketat sisi server (magic number, full decode, re-encode bersih, nama UUID) untuk upload gambar
        $rasterExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $expectsOnlyImages = !empty($allowedExts) && empty(array_diff($allowedExts, $rasterExts));
        $isImageExt = in_array($fileExt, $rasterExts);

        if ($expectsOnlyImages || $isImageExt) {
            $imgResult = self::validateAndReencodeImage($fileArray['tmp_name'], $targetLocalDir);
            if (!$imgResult['success']) {
                return ['success' => false, 'error' => $imgResult['error']];
            }
            $newFileName = $imgResult['filename'];
            $targetFilePath = $targetLocalDir . $newFileName;
        } else {
            $cleanPrefix = strtolower(str_replace('/', '_', $subPath));
            $newFileName = $cleanPrefix . '_' . date('Ymd_His') . '_' . uniqid() . '.' . $fileExt;
            $targetFilePath = $targetLocalDir . $newFileName;

            $moved = false;
            if (is_uploaded_file($fileArray['tmp_name'])) {
                $moved = move_uploaded_file($fileArray['tmp_name'], $targetFilePath);
            } else {
                $moved = @copy($fileArray['tmp_name'], $targetFilePath);
            }

            if (!$moved) {
                return ['success' => false, 'error' => 'Gagal menyimpan berkas ke server lokal.'];
            }
        }

        $localWebPath = 'uploads/' . $subPath . '/' . $newFileName;

        // 2. Jika Penyimpanan di-setting ke Cloud (OneDrive / SharePoint)
        $isImage = in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
        $isUiAsset = in_array($moduleSubFolder, ['Exam_Banks', 'Custom_Forms', 'Mine_Permits']) 
            || str_starts_with($moduleSubFolder, 'Exam_Banks') 
            || str_starts_with($moduleSubFolder, 'Custom_Forms')
            || str_starts_with($moduleSubFolder, 'Mine_Permits');

        if (in_array($this->provider, ['onedrive_biz', 'onedrive_personal'])) {
            $cloudResult = $this->uploadToOneDrive($targetFilePath, $subPath, $newFileName);
            if ($cloudResult['success']) {
                $cloudUrl = $cloudResult['web_url'] ?? $localWebPath;
                // Hanya hapus berkas lokal jika BUKAN gambar / aset UI (seperti dokumen PDF besar di Safety_Documents)
                if (!$isImage && !$isUiAsset) {
                    @unlink($targetFilePath);
                }
                return [
                    'success' => true,
                    'path' => ($isImage || $isUiAsset) ? $localWebPath : $cloudUrl,
                    'cloud_url' => $cloudUrl,
                    'onedrive_url' => $cloudUrl,
                    'provider' => $this->provider
                ];
            }
        } elseif ($this->provider === 'sharepoint') {
            $cloudResult = $this->uploadToSharePoint($targetFilePath, $subPath, $newFileName);
            if ($cloudResult['success']) {
                $cloudUrl = $cloudResult['web_url'] ?? $localWebPath;
                // Hanya hapus berkas lokal jika BUKAN gambar / aset UI
                if (!$isImage && !$isUiAsset) {
                    @unlink($targetFilePath);
                }
                return [
                    'success' => true,
                    'path' => ($isImage || $isUiAsset) ? $localWebPath : $cloudUrl,
                    'cloud_url' => $cloudUrl,
                    'sharepoint_url' => $cloudUrl,
                    'provider' => $this->provider
                ];
            }
        }

        return [
            'success' => true,
            'path' => $localWebPath,
            'onedrive_url' => null,
            'provider' => 'local'
        ];
    }

    /**
     * Integrasi Microsoft Graph API untuk upload file ke OneDrive
     */
    private function uploadToOneDrive($localFilePath, $subFolderRelative, $fileName) {
        $clientId     = $this->config['client_id'] ?? '';
        $clientSecret = $this->config['client_secret'] ?? '';
        $tenantId     = $this->config['tenant_id'] ?? 'common';
        $rootFolder   = trim($this->config['folder_path'] ?? '/Portal OHS', '/');

        if (!function_exists('curl_init')) {
            return ['success' => false, 'error' => 'Ekstensi PHP cURL belum aktif di php.ini. Berkas dialihkan ke penyimpanan lokal.'];
        }

        if (empty($clientId) || empty($clientSecret)) {
            // Kredensial OneDrive belum diisi di Pengaturan Sistem -> fallback ke lokal
            return ['success' => false, 'error' => 'Kredensial OneDrive belum dikonfigurasi.'];
        }

        try {
            // Token Request via OAuth2 Client Credentials
            $tokenUrl = "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token";
            $postData = http_build_query([
                'grant_type'    => 'client_credentials',
                'client_id'     => $clientId,
                'client_secret' => $clientSecret,
                'scope'         => 'https://graph.microsoft.com/.default'
            ]);

            $ch = curl_init($tokenUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            $resp = curl_exec($ch);
            curl_close($ch);

            $tokenData = json_decode($resp, true);
            if (empty($tokenData['access_token'])) {
                return ['success' => false, 'error' => 'Gagal autentikasi Microsoft Graph API.'];
            }

            $accessToken = $tokenData['access_token'];

            $cleanSubFolder = trim($subFolderRelative, '/\\');
            if (empty($cleanSubFolder) || strcasecmp($cleanSubFolder, $rootFolder) === 0) {
                $fullCloudPath = $rootFolder . '/' . $fileName;
            } elseif (str_starts_with(strtolower($cleanSubFolder), strtolower($rootFolder) . '/')) {
                $fullCloudPath = $cleanSubFolder . '/' . $fileName;
            } else {
                $fullCloudPath = $rootFolder . '/' . $cleanSubFolder . '/' . $fileName;
            }
            $remotePathEncoded = rawurlencode($fullCloudPath);
            $uploadUrl = "https://graph.microsoft.com/v1.0/drive/root:/{$remotePathEncoded}:/content";

            $fileContent = file_get_contents($localFilePath);
            $ch = curl_init($uploadUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, $fileContent);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: ' . mime_content_type($localFilePath)
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            $uploadResp = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 || $httpCode === 201) {
                $uploadData = json_decode($uploadResp, true);
                return ['success' => true, 'web_url' => $uploadData['webUrl'] ?? null];
            } else {
                return ['success' => false, 'error' => 'Graph API Upload error code: ' . $httpCode];
            }
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Integrasi Microsoft Graph API untuk upload file ke SharePoint Online Document Library
     */
    public function uploadToSharePoint($localFilePath, $subFolderRelative, $fileName) {
        $siteUrl      = trim($this->config['site_url'] ?? '');
        $clientId     = trim($this->config['client_id'] ?? '');
        $clientSecret = trim($this->config['client_secret'] ?? '');
        $tenantId     = trim($this->config['tenant_id'] ?? '');
        $libraryName  = trim($this->config['library'] ?? 'Documents');

        if (!function_exists('curl_init')) {
            return ['success' => false, 'error' => 'Ekstensi PHP cURL belum aktif di php.ini. Berkas dialihkan ke penyimpanan lokal.'];
        }

        if (empty($siteUrl) || empty($clientId) || empty($clientSecret) || empty($tenantId)) {
            return ['success' => false, 'error' => 'Kredensial SharePoint (Site URL, Client ID, Tenant ID, Client Secret) belum diisi lengkap.'];
        }

        try {
            // 1. Get OAuth2 Token
            $tokenUrl = "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token";
            $postData = http_build_query([
                'grant_type'    => 'client_credentials',
                'client_id'     => $clientId,
                'client_secret' => $clientSecret,
                'scope'         => 'https://graph.microsoft.com/.default'
            ]);

            $ch = curl_init($tokenUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            $resp = curl_exec($ch);
            curl_close($ch);

            $tokenData = json_decode($resp, true);
            if (empty($tokenData['access_token'])) {
                $errDesc = $tokenData['error_description'] ?? ($tokenData['error'] ?? 'Gagal autentikasi Microsoft Graph API.');
                return ['success' => false, 'error' => 'Gagal autentikasi Azure: ' . $errDesc];
            }

            $accessToken = $tokenData['access_token'];

            // 2. Get Site ID from SharePoint Site URL
            $parsedUrl = parse_url($siteUrl);
            $host = $parsedUrl['host'] ?? '';
            $path = trim($parsedUrl['path'] ?? '', '/');

            if (empty($host)) {
                return ['success' => false, 'error' => 'Format URL Site SharePoint tidak valid.'];
            }

            $siteEndpoint = !empty($path)
                ? "https://graph.microsoft.com/v1.0/sites/{$host}:/{$path}"
                : "https://graph.microsoft.com/v1.0/sites/{$host}";

            $ch = curl_init($siteEndpoint);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken,
                'Accept: application/json'
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            $siteResp = curl_exec($ch);
            $siteCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $siteData = json_decode($siteResp, true);
            if ($siteCode === 401 || $siteCode === 403) {
                return ['success' => false, 'error' => 'Akses ditolak (HTTP ' . $siteCode . '). Pastikan App Registration di Azure memiliki API Permission "Sites.ReadWrite.All" (tipe Application) dan telah diberikan "Admin Consent".'];
            }
            if ($siteCode !== 200 || empty($siteData['id'])) {
                $msg = $siteData['error']['message'] ?? ('HTTP error ' . $siteCode);
                return ['success' => false, 'error' => 'Site SharePoint tidak ditemukan atau Graph API error: ' . $msg];
            }

            $siteId = $siteData['id'];

            // 3. Get Drives / Document Library ID
            $drivesEndpoint = "https://graph.microsoft.com/v1.0/sites/{$siteId}/drives";
            $ch = curl_init($drivesEndpoint);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken,
                'Accept: application/json'
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            $drivesResp = curl_exec($ch);
            curl_close($ch);

            $drivesData = json_decode($drivesResp, true);
            $driveId = null;
            $foundDriveName = '';

            if (!empty($drivesData['value'])) {
                foreach ($drivesData['value'] as $drive) {
                    if (strcasecmp($drive['name'], $libraryName) === 0) {
                        $driveId = $drive['id'];
                        $foundDriveName = $drive['name'];
                        break;
                    }
                }
                // Fallback jika tidak cocok persis
                if (!$driveId) {
                    $driveId = $drivesData['value'][0]['id'] ?? null;
                    $foundDriveName = $drivesData['value'][0]['name'] ?? '';
                }
            }

            if (!$driveId) {
                return ['success' => false, 'error' => 'Document Library "' . $libraryName . '" tidak ditemukan di SharePoint Site.'];
            }

            // 4. Determine root folder & full cloud path
            $rootFolder = !empty($this->config['library']) ? trim($this->config['library'], '/\\') : (!empty($this->config['folder_path']) ? trim($this->config['folder_path'], '/\\') : 'Portal OHS');
            
            $cleanSubFolder = trim($subFolderRelative, '/\\');
            if (empty($cleanSubFolder) || strcasecmp($cleanSubFolder, $rootFolder) === 0) {
                $fullCloudPath = $rootFolder . '/' . $fileName;
            } elseif (str_starts_with(strtolower($cleanSubFolder), strtolower($rootFolder) . '/')) {
                $fullCloudPath = $cleanSubFolder . '/' . $fileName;
            } else {
                $fullCloudPath = $rootFolder . '/' . $cleanSubFolder . '/' . $fileName;
            }

            $remotePathEncoded = rawurlencode($fullCloudPath);
            $uploadUrl = "https://graph.microsoft.com/v1.0/sites/{$siteId}/drives/{$driveId}/root:/{$remotePathEncoded}:/content";

            $fileContent = file_get_contents($localFilePath);
            $ch = curl_init($uploadUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, $fileContent);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: ' . mime_content_type($localFilePath)
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            $uploadResp = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 || $httpCode === 201) {
                $uploadData = json_decode($uploadResp, true);
                return [
                    'success' => true, 
                    'web_url' => $uploadData['webUrl'] ?? null,
                    'drive_name' => $foundDriveName
                ];
            } else {
                $errJson = json_decode($uploadResp, true);
                $msg = $errJson['error']['message'] ?? ('HTTP error ' . $httpCode);
                return ['success' => false, 'error' => 'Gagal mengunggah ke SharePoint: ' . $msg];
            }
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Membuat folder inisialisasi awal di SharePoint Online & memverifikasi koneksi API
     */
    public function createSharePointInitFolder() {
        $tempFile = sys_get_temp_dir() . '/ohs_portal_init_' . time() . '.json';
        file_put_contents($tempFile, json_encode([
            'system' => 'OHS Portal',
            'initialized_at' => date('Y-m-d H:i:s'),
            'status' => 'Connected to SharePoint'
        ], JSON_PRETTY_PRINT));

        $targetFolder = !empty($this->config['library']) ? trim($this->config['library']) : 'Portal OHS';
        $res = $this->uploadToSharePoint($tempFile, $targetFolder, 'readme_ohs_portal.json');
        @unlink($tempFile);
        return $res;
    }

    /**
     * Uji koneksi lokasi/provider penyimpanan berdasarkan parameter konfigurasi
     *
     * @param string $provider
     * @param array $config
     * @return array ['success' => bool, 'message' => string, 'error' => string]
     */
    public function testConnectionWithConfig($provider, array $config = []) {
        if ($provider === 'local') {
            $testDir = __DIR__ . '/../uploads/';
            if (!is_dir($testDir)) {
                @mkdir($testDir, 0755, true);
            }
            if (is_writable($testDir)) {
                return [
                    'success' => true,
                    'message' => 'Penyimpanan Lokal Server beroperasi dengan baik. Direktori uploads/ dapat ditulis.'
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Direktori uploads/ pada server lokal tidak memiliki izin tulis (Permission Denied).'
                ];
            }
        }

        if (in_array($provider, ['sharepoint', 'onedrive_biz', 'onedrive_personal']) && !function_exists('curl_init')) {
            return [
                'success' => false,
                'error' => 'Ekstensi PHP cURL belum aktif di server ini. Silakan aktifkan extension=curl pada php.ini.'
            ];
        }

        if ($provider === 'sharepoint') {
            $tempConfig   = $this->config;
            $tempProvider = $this->provider;

            $this->provider = 'sharepoint';
            $this->config   = $config;

            $res = $this->createSharePointInitFolder();

            $this->config   = $tempConfig;
            $this->provider = $tempProvider;

            if ($res['success']) {
                $libName = htmlspecialchars($res['drive_name'] ?? ($config['library'] ?? 'Portal OHS'));
                return [
                    'success' => true,
                    'message' => 'Tes koneksi SharePoint Online BERHASIL! Terhubung ke Document Library "' . $libName . '" dan folder "' . $libName . '" siap digunakan.'
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Tes koneksi SharePoint GAGAL: ' . ($res['error'] ?? 'Terjadi kesalahan saat menguji autentikasi.')
                ];
            }
        }

        if (in_array($provider, ['onedrive_biz', 'onedrive_personal'])) {
            $clientId     = trim($config['client_id'] ?? '');
            $clientSecret = trim($config['client_secret'] ?? '');
            $tenantId     = trim($config['tenant_id'] ?? '');
            if (empty($tenantId)) {
                $tenantId = ($provider === 'onedrive_personal') ? 'consumers' : 'common';
            }

            if (empty($clientId) || empty($clientSecret)) {
                return [
                    'success' => false,
                    'error' => 'Client ID dan Client Secret wajib diisi untuk tes koneksi OneDrive.'
                ];
            }

            try {
                $tokenUrl = "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token";
                $postData = http_build_query([
                    'grant_type'    => 'client_credentials',
                    'client_id'     => $clientId,
                    'client_secret' => $clientSecret,
                    'scope'         => 'https://graph.microsoft.com/.default'
                ]);

                $ch = curl_init($tokenUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
                curl_setopt($ch, CURLOPT_TIMEOUT, 15);
                $resp = curl_exec($ch);
                $curlErr = curl_error($ch);
                curl_close($ch);

                if (!empty($curlErr)) {
                    return [
                        'success' => false,
                        'error' => 'Gagal terhubung ke Microsoft Token Endpoint: ' . $curlErr
                    ];
                }

                $tokenData = json_decode($resp, true);
                if (!empty($tokenData['access_token'])) {
                    return [
                        'success' => true,
                        'message' => 'Tes koneksi OneDrive BERHASIL! Token akses Microsoft Graph API terverifikasi.'
                    ];
                } else {
                    $errDesc = $tokenData['error_description'] ?? ($tokenData['error'] ?? 'Gagal autentikasi Microsoft Graph API.');
                    return [
                        'success' => false,
                        'error' => 'Tes koneksi OneDrive GAGAL: ' . $errDesc
                    ];
                }
            } catch (Exception $e) {
                return [
                    'success' => false,
                    'error' => 'Kesalahan saat tes koneksi OneDrive: ' . $e->getMessage()
                ];
            }
        }

        if ($provider === 'google_drive') {
            $jsonStr  = trim($config['service_account_json'] ?? '');
            $folderId = trim($config['folder_id'] ?? '');

            if (empty($jsonStr) || empty($folderId)) {
                return [
                    'success' => false,
                    'error' => 'Folder ID dan Service Account JSON wajib diisi.'
                ];
            }

            $jsonArr = json_decode($jsonStr, true);
            if (!$jsonArr || empty($jsonArr['client_email']) || empty($jsonArr['private_key'])) {
                return [
                    'success' => false,
                    'error' => 'Format JSON Service Account tidak valid. Pastikan JSON memuat "client_email" dan "private_key".'
                ];
            }

            return [
                'success' => true,
                'message' => 'Format Kredensial Google Drive Service Account VALID (Client Email: ' . htmlspecialchars($jsonArr['client_email']) . ').'
            ];
        }

        return [
            'success' => false,
            'error' => 'Provider penyimpanan tidak valid.'
        ];
    }


    /**
     * Kompresi & Resize Gambar Otomatis di Server
     */
    public static function compressImage($filePath, $quality = 80, $maxWidth = 1600) {
        if (!file_exists($filePath) || !function_exists('imagecreatefromstring')) {
            return;
        }

        $info = @getimagesize($filePath);
        if (!$info) return;

        $mime = $info['mime'] ?? '';
        if (!str_contains($mime, 'image')) return;

        $width = $info[0] ?? 0;
        $height = $info[1] ?? 0;
        if ($width <= 0 || $height <= 0) return;

        // Skip jika gambar sudah sangat kecil
        if ($width <= $maxWidth && filesize($filePath) < 300 * 1024) {
            return;
        }

        $fileContent = @file_get_contents($filePath);
        if (!$fileContent) return;

        $image = @imagecreatefromstring($fileContent);
        if (!$image) return;

        if ($width > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = (int)($height * ($maxWidth / $width));
        } else {
            $newWidth = $width;
            $newHeight = $height;
        }

        $resized = imagecreatetruecolor($newWidth, $newHeight);

        if ($mime === 'image/png' || $mime === 'image/webp' || $mime === 'image/gif') {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
            imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
        }

        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        if ($mime === 'image/png') {
            imagepng($resized, $filePath, 8);
        } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
            imagewebp($resized, $filePath, $quality);
        } else {
            imagejpeg($resized, $filePath, $quality);
        }

        imagedestroy($image);
        imagedestroy($resized);
    }

    /**
     * Mengunduh berkas gambar dari SharePoint Online atau OneDrive via Microsoft Graph API
     * dan mengembalikan array ['data' => binary, 'mime' => string] atau false jika gagal.
     */
    public static function fetchCloudImage($cloudUrl) {
        if (empty($cloudUrl) || !function_exists('curl_init')) {
            return false;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['app_settings']['storage_config'])) {
            require_once __DIR__ . '/../models/Setting.php';
            Setting::load();
        }

        $settings = $_SESSION['app_settings'] ?? [];
        $cfg = $settings['storage_config'] ?? [];
        if (is_string($cfg)) {
            $cfg = json_decode($cfg, true) ?? [];
        }

        $clientId     = trim($cfg['client_id'] ?? '');
        $clientSecret = trim($cfg['client_secret'] ?? '');
        $tenantId     = trim($cfg['tenant_id'] ?? 'common');

        if (empty($clientId) || empty($clientSecret)) {
            return false;
        }

        // 1. Dapatkan Token OAuth2 Microsoft Graph API
        $tokenUrl = "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token";
        $ch = curl_init($tokenUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'grant_type'    => 'client_credentials',
                'client_id'     => $clientId,
                'client_secret' => $clientSecret,
                'scope'         => 'https://graph.microsoft.com/.default'
            ]),
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_TIMEOUT    => 10,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $resp = curl_exec($ch);
        curl_close($ch);

        $tokenData = json_decode($resp, true);
        $accessToken = $tokenData['access_token'] ?? null;
        if (!$accessToken) {
            return false;
        }

        // 2. Encode webUrl ke sharing token Microsoft Graph API
        $encodedUrl = base64_encode($cloudUrl);
        $encodedUrl = rtrim($encodedUrl, '=');
        $encodedUrl = str_replace(['+', '/'], ['-', '_'], $encodedUrl);
        $shareToken = 'u!' . $encodedUrl;

        $graphUrl = "https://graph.microsoft.com/v1.0/shares/{$shareToken}/driveItem/content";

        // Ambil header redirect 302 dari Graph API (jangan follow location langsung dengan header Bearer)
        $ch = curl_init($graphUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $accessToken,
            ],
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $redirectUrl = null;
        if (preg_match('/^location:\s*(.*)$/mi', $response, $matches)) {
            $redirectUrl = trim($matches[1]);
        }

        if ($redirectUrl) {
            // Unduh dari redirect URL (tempauth) tanpa Authorization header
            $ch = curl_init($redirectUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 5,
                CURLOPT_TIMEOUT        => 25,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $imageData = curl_exec($ch);
            $finalCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $mimeType  = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
            curl_close($ch);

            if ($finalCode === 200 && !empty($imageData) && strlen($imageData) > 100) {
                if (empty($mimeType) || str_contains($mimeType, 'octet-stream')) {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mimeType = $finfo->buffer($imageData) ?: 'image/jpeg';
                }
                return ['data' => $imageData, 'mime' => $mimeType];
            }
        }

        // Fallback: Jika tidak redirect atau format direct download
        $ch = curl_init($cloudUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $imageData = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $mimeType  = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if ($httpCode === 200 && !empty($imageData) && strlen($imageData) > 100) {
            return ['data' => $imageData, 'mime' => $mimeType ?: 'image/jpeg'];
        }

        return false;
    }

    /**
     * Mengubah path atau URL berkas gambar menjadi URL yang siap dirender di browser
     * Mendukung URL lokal, URL Cloud (SharePoint/OneDrive via auto-cache & proxy), dan Data URL.
     *
     * @param string|null $path
     * @return string
     */
    public static function getDisplayUrl($path) {
        if (empty($path)) {
            return '';
        }

        $path = trim($path);

        // 1. Data URL (Base64) langsung dikembalikan
        if (str_starts_with($path, 'data:image')) {
            return $path;
        }

        // 2. Jika bukan HTTP (Local path)
        if (!str_starts_with($path, 'http://') && !str_starts_with($path, 'https://')) {
            // Hilangkan awalan ganda seperti ../, app/, dsb.
            $clean = preg_replace('/^(\.\.\/|app\/|\/)+/', '', $path);
            return $clean;
        }

        // 3. Jika merupakan URL Cloud (SharePoint / OneDrive)
        if (str_contains($path, 'sharepoint.com') || str_contains($path, 'onedrive') || str_contains($path, '1drv.ms')) {
            // Cek apakah berkas dengan nama yang sama sudah ada di uploads/Exam_Banks/ dsb.
            $baseName = basename(parse_url($path, PHP_URL_PATH) ?? '');
            if (!empty($baseName)) {
                $subDirs = ['Exam_Banks', 'Custom_Forms', 'Mine_Permits', 'Hazard_Reports', 'Near_Miss_Reports', 'Incident_Reports'];
                foreach ($subDirs as $sub) {
                    $possibleLocal = __DIR__ . '/../uploads/' . $sub . '/' . $baseName;
                    if (file_exists($possibleLocal)) {
                        return 'uploads/' . $sub . '/' . $baseName;
                    }
                }
            }

            // Cek apakah berkas sudah ada di cache lokal
            $cacheDir = __DIR__ . '/../uploads/cache/';
            $ext = strtolower(pathinfo(parse_url($path, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)) ?: 'jpg';
            $hash = md5($path);
            $cacheFilename = $hash . '.' . $ext;
            $cacheFilePath = $cacheDir . $cacheFilename;

            if (file_exists($cacheFilePath)) {
                return 'uploads/cache/' . $cacheFilename;
            }

            // Jika belum di-cache, gunakan endpoint proxy gambar
            return 'index.php?url=home/imageProxy&src=' . rawurlencode($path);
        }

        // 4. URL eksternal biasa
        return $path;
    }

    /**
     * Validasi ketat gambar di sisi server:
     * - Tidak mempercayai ekstensi atau Content-Type dari klien
     * - Memeriksa magic number (JPEG, PNG, WebP)
     * - Memanggil Python Pillow (validate_cli.py) untuk full decode, anti decompression-bomb,
     *   re-encode bersih (hapus metadata/polyglot), dan penamaan UUID
     * - Fallback aman menggunakan PHP GD jika exec tidak tersedia
     */
    private static function validateAndReencodeImage(string $tmpPath, string $targetLocalDir): array {
        if (!is_file($tmpPath) || !is_readable($tmpPath)) {
            return ['success' => false, 'error' => 'Berkas gambar tidak dapat dibaca di server.'];
        }

        $head = @file_get_contents($tmpPath, false, null, 0, 512);
        if ($head === false || strlen($head) < 12) {
            return ['success' => false, 'error' => 'Berkas terlalu kecil atau bukan gambar yang valid.'];
        }

        $headLower = strtolower(ltrim($head));
        if (
            str_starts_with($headLower, '<svg') ||
            str_starts_with($headLower, '<?xml') ||
            str_contains($headLower, '<svg') ||
            str_contains($headLower, '<?php') ||
            str_starts_with($headLower, '<html') ||
            str_starts_with($headLower, '<!doctype')
        ) {
            return ['success' => false, 'error' => 'Berkas ditolak: terdeteksi konten skrip/XML/PHP/SVG non-gambar.'];
        }

        $isJpeg = substr($head, 0, 3) === "\xFF\xD8\xFF";
        $isPng  = substr($head, 0, 8) === "\x89PNG\r\n\x1A\n";
        $isWebp = substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP';

        if (!$isJpeg && !$isPng && !$isWebp) {
            return ['success' => false, 'error' => 'Berkas ditolak: magic number bukan JPEG, PNG, atau WebP yang valid.'];
        }

        $cliScript = __DIR__ . '/../../image_upload_service/validate_cli.py';
        if (function_exists('exec') && is_file($cliScript)) {
            $cmd = 'python3 ' . escapeshellarg($cliScript) . ' ' . escapeshellarg($tmpPath) . ' ' . escapeshellarg($targetLocalDir) . ' ' . (100 * 1024 * 1024) . ' 2>&1';
            $outLines = [];
            $exitCode = 1;
            @exec($cmd, $outLines, $exitCode);
            $rawOut = trim(implode("\n", $outLines));
            $decoded = json_decode($rawOut, true);

            if (is_array($decoded)) {
                if (!empty($decoded['success']) && !empty($decoded['filename'])) {
                    self::compressImage($targetLocalDir . $decoded['filename'], 80, 1600);
                    return ['success' => true, 'filename' => $decoded['filename']];
                }
                return ['success' => false, 'error' => $decoded['error'] ?? 'File gambar ditolak oleh validator Pillow.'];
            }
        }

        // Fallback PHP GD apabila exec() dinonaktifkan
        $info = @getimagesize($tmpPath);
        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return ['success' => false, 'error' => 'Berkas ditolak: bukan gambar yang dapat didecode.'];
        }
        if (($info[0] * $info[1]) > 25000000) {
            return ['success' => false, 'error' => 'Dimensi gambar melebihi batas maksimal 25 MP.'];
        }

        $bytes = @file_get_contents($tmpPath);
        $img = $bytes !== false ? @imagecreatefromstring($bytes) : false;
        if (!$img) {
            return ['success' => false, 'error' => 'Berkas gambar rusak atau tidak dapat diproses.'];
        }

        try {
            $uuid = bin2hex(random_bytes(16));
        } catch (Exception $e) {
            $uuid = md5(uniqid((string)mt_rand(), true));
        }

        if ($isPng) {
            $filename = $uuid . '.png';
            imagealphablending($img, false);
            imagesavealpha($img, true);
            $ok = @imagepng($img, $targetLocalDir . $filename, 6);
        } elseif ($isWebp && function_exists('imagewebp')) {
            $filename = $uuid . '.webp';
            $ok = @imagewebp($img, $targetLocalDir . $filename, 85);
        } else {
            $filename = $uuid . '.jpg';
            $ok = @imagejpeg($img, $targetLocalDir . $filename, 85);
        }
        imagedestroy($img);

        if (!$ok) {
            return ['success' => false, 'error' => 'Gagal melakukan re-encode gambar bersih.'];
        }
        self::compressImage($targetLocalDir . $filename, 80, 1600);
        return ['success' => true, 'filename' => $filename];
    }
}
