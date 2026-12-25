<?php
/**
 * MailService — Layanan Pengiriman Email Notifikasi via SMTP (TLS/SSL)
 * Mendukung Microsoft 365, Gmail, maupun SMTP Server internal/hosting tanpa dependensi eksternal.
 */
class MailService {
    private $config;

    public function __construct(?array $overrideConfig = null) {
        if ($overrideConfig !== null) {
            $this->config = $overrideConfig;
            return;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['app_settings']['smtp_config'])) {
            require_once __DIR__ . '/../models/Setting.php';
            Setting::load();
        }

        $raw = $_SESSION['app_settings']['smtp_config'] ?? [];
        if (is_string($raw)) {
            $raw = json_decode($raw, true) ?? [];
        }
        $this->config = is_array($raw) ? $raw : [];
    }

    public function isEnabled(): bool {
        return !empty($this->config['enabled']) && !empty($this->config['host']);
    }

    /**
     * Memecah dan memvalidasi daftar email yang dipisahkan koma/titik-koma/baris baru
     */
    public static function parseEmailList($raw): array {
        if (is_array($raw)) {
            $raw = implode(',', $raw);
        }
        $parts = preg_split('/[\s,;]+/', trim((string)$raw), -1, PREG_SPLIT_NO_EMPTY);
        $valid = [];
        foreach ($parts as $email) {
            $clean = trim($email);
            if ($clean !== '' && filter_var($clean, FILTER_VALIDATE_EMAIL)) {
                $valid[strtolower($clean)] = $clean;
            }
        }
        return array_values($valid);
    }

    /**
     * Mengirim email HTML melalui SMTP (mendukung inline image CID via multipart/related)
     */
    public function send($toEmails, string $subject, string $htmlBody, $ccEmails = [], array $inlineImages = []): array {
        $toList = self::parseEmailList($toEmails);
        $ccList = self::parseEmailList($ccEmails);
        // Hindari duplikasi CC yang sudah ada di To
        $toLower = array_map('strtolower', $toList);
        $ccList = array_values(array_filter($ccList, fn($e) => !in_array(strtolower($e), $toLower, true)));

        if (empty($toList)) {
            return ['success' => false, 'error' => 'Tidak ada alamat email penerima yang valid.'];
        }

        if (!$this->isEnabled()) {
            return ['success' => false, 'error' => 'Konfigurasi Email SMTP belum diaktifkan di Pengaturan Sistem.'];
        }

        $host       = trim((string)($this->config['host'] ?? ''));
        $port       = (int)($this->config['port'] ?? 587);
        $encryption = strtolower(trim((string)($this->config['encryption'] ?? 'tls')));
        $username   = trim((string)($this->config['username'] ?? ''));
        $password   = (string)($this->config['password'] ?? '');
        $fromEmail  = trim((string)($this->config['from_email'] ?? $username));
        $fromName   = trim((string)($this->config['from_name'] ?? ($_SESSION['app_settings']['app_name_short'] ?? 'OHS Portal')));

        if ($host === '' || $port <= 0 || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Host, Port, atau Email Pengirim SMTP tidak valid.'];
        }

        $transport = ($encryption === 'ssl') ? 'ssl://' . $host : 'tcp://' . $host;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false
            ]
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client($transport . ':' . $port, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            return ['success' => false, 'error' => "Gagal terhubung ke server SMTP ({$host}:{$port}): {$errstr}"];
        }

        stream_set_timeout($socket, 12);

        try {
            $this->expectCode($socket, [220]);

            $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
            $this->sendCmd($socket, "EHLO {$ehloHost}", [250]);

            if ($encryption === 'tls') {
                $this->sendCmd($socket, "STARTTLS", [220]);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new Exception('Gagal memulai enkripsi STARTTLS.');
                }
                $this->sendCmd($socket, "EHLO {$ehloHost}", [250]);
            }

            if ($username !== '') {
                $this->sendCmd($socket, "AUTH LOGIN", [334]);
                $this->sendCmd($socket, base64_encode($username), [334]);
                $this->sendCmd($socket, base64_encode($password), [235]);
            }

            $this->sendCmd($socket, "MAIL FROM:<{$fromEmail}>", [250]);

            $allRecipients = array_merge($toList, $ccList);
            foreach ($allRecipients as $rcpt) {
                $this->sendCmd($socket, "RCPT TO:<{$rcpt}>", [250, 251]);
            }

            $this->sendCmd($socket, "DATA", [354]);

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $headers = [
                "Date: " . date('r'),
                "From: {$encodedFromName} <{$fromEmail}>",
                "To: " . implode(', ', $toList),
            ];
            if (!empty($ccList)) {
                $headers[] = "Cc: " . implode(', ', $ccList);
            }
            $headers[] = "Subject: {$encodedSubject}";
            $headers[] = "MIME-Version: 1.0";

            // Filter inline images yang benar-benar ada (dari bytes in-memory atau file di disk)
            $validImages = [];
            foreach ($inlineImages as $img) {
                if (!empty($img['cid']) && (!empty($img['data']) || (!empty($img['path']) && is_file($img['path']) && is_readable($img['path'])))) {
                    $validImages[] = $img;
                }
            }

            if (empty($validImages)) {
                $headers[] = "Content-Type: text/html; charset=UTF-8";
                $headers[] = "Content-Transfer-Encoding: base64";
                $bodyPart = chunk_split(base64_encode($htmlBody));
            } else {
                $boundary = 'ohs_rel_' . md5(uniqid((string)mt_rand(), true));
                $headers[] = "Content-Type: multipart/related; boundary=\"{$boundary}\"";

                $parts = [];
                $parts[] = "--{$boundary}\r\n"
                    . "Content-Type: text/html; charset=UTF-8\r\n"
                    . "Content-Transfer-Encoding: base64\r\n\r\n"
                    . chunk_split(base64_encode($htmlBody));

                foreach ($validImages as $img) {
                    $cid = preg_replace('/[^a-zA-Z0-9_.-]/', '', $img['cid']);
                    $rawBytes = !empty($img['data']) ? $img['data'] : @file_get_contents($img['path']);
                    if ($rawBytes === false || $rawBytes === '') continue;
                    $mime = !empty($img['mime']) ? $img['mime'] : (@mime_content_type($img['path']) ?: 'image/jpeg');
                    $fname = basename($img['filename'] ?? ($img['name'] ?? ($img['path'] ?? 'image.jpg')));
                    $parts[] = "--{$boundary}\r\n"
                        . "Content-Type: {$mime}; name=\"{$fname}\"\r\n"
                        . "Content-Transfer-Encoding: base64\r\n"
                        . "Content-ID: <{$cid}>\r\n"
                        . "Content-Disposition: inline; filename=\"{$fname}\"\r\n\r\n"
                        . chunk_split(base64_encode($rawBytes));
                }
                $parts[] = "--{$boundary}--";
                $bodyPart = implode("\r\n", $parts);
            }

            $message = implode("\r\n", $headers) . "\r\n\r\n" . $bodyPart;
            // Dot-stuffing sesuai RFC 5321
            $message = preg_replace('/^\./m', '..', $message);

            fwrite($socket, $message . "\r\n.\r\n");
            $this->expectCode($socket, [250]);

            @fwrite($socket, "QUIT\r\n");
            fclose($socket);

            return [
                'success' => true,
                'error' => null,
                'sent_to' => $allRecipients
            ];
        } catch (Exception $e) {
            if (is_resource($socket)) {
                @fclose($socket);
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function sendCmd($socket, string $cmd, array $expectedCodes): string {
        fwrite($socket, $cmd . "\r\n");
        return $this->expectCode($socket, $expectedCodes);
    }

    private function expectCode($socket, array $expectedCodes): string {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        if ($response === '') {
            throw new Exception('Koneksi SMTP terputus atau timeout.');
        }
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new Exception('SMTP Error (' . $code . '): ' . trim($response));
        }
        return $response;
    }

    /**
     * Mengirim notifikasi HTML penugasan PIC Hazard Report (kompatibel Outlook Desktop & Webmail)
     */
    public function sendHazardAssignmentNotification(array $report, array $toEmails, array $ccEmails = [], string $portalUrl = '', array $inlineImages = []): array {
        $appShort    = $_SESSION['app_settings']['app_name_short'] ?? 'BMC PORTAL';
        $companyLong = $_SESSION['app_settings']['company_name_long'] ?? 'BMC Project';

        $id          = (int)($report['id'] ?? 0);
        $nomorLap    = trim((string)($report['nomor_laporan'] ?? ''));
        $labelNomor  = $nomorLap !== '' ? "#{$nomorLap}" : "#{$id}";
        $lokasi      = htmlspecialchars((string)($report['lokasi'] ?? '-'));
        $deskripsi   = nl2br(htmlspecialchars((string)($report['deskripsi_temuan'] ?? '-')));
        $pelapor     = htmlspecialchars((string)($report['nama_pelapor'] ?? '-'));
        $nikPelapor  = htmlspecialchars((string)($report['nik'] ?? '-'));
        $risk        = htmlspecialchars((string)($report['tingkat_resiko'] ?? 'C'));
        $perusahaan  = htmlspecialchars((string)($report['perusahaan'] ?? '-'));
        $deptPic     = htmlspecialchars((string)($report['pic_departemen'] ?? '-'));
        $picName     = htmlspecialchars((string)($report['pic_name'] ?? ''));
        $dueRaw      = $report['target_due_date'] ?? '';
        $dueText     = $dueRaw ? date('d M Y', strtotime($dueRaw)) : '-';
        $tglLapor    = !empty($report['created_at']) ? date('d M Y H:i', strtotime($report['created_at'])) : date('d M Y H:i');
        $catatanVal     = trim((string)($report['catatan_validasi'] ?? ''));
        $rekomendasiVal = trim((string)($report['rekomendasi_perbaikan'] ?? ''));
        $fotoUrl     = trim((string)($report['foto_url'] ?? ''));
        $hasInline   = !empty($inlineImages);

        $riskBg = '#059669';
        if (str_contains(strtoupper($risk), 'AA') || str_contains(strtoupper($risk), 'KRITIS')) {
            $riskBg = '#dc2626';
        } elseif (str_contains(strtoupper($risk), 'A') || str_contains(strtoupper($risk), 'TINGGI')) {
            $riskBg = '#ea580c';
        } elseif (str_contains(strtoupper($risk), 'B') || str_contains(strtoupper($risk), 'SEDANG')) {
            $riskBg = '#d97706';
        }

        $subject = "[{$appShort} Hazard {$labelNomor}] Penugasan Tindak Lanjut - {$deptPic} (Target: {$dueText})";

        $picLine = $picName !== '' ? "<strong>{$picName}</strong> ({$deptPic})" : "<strong>{$deptPic}</strong>";
        $catatanBlock = $catatanVal !== ''
            ? "<tr><td style=\"padding: 9px 0; color: #64748b; width: 170px; vertical-align: top; border-bottom: 1px solid #f1f5f9;\">Catatan Validasi OHS</td><td style=\"padding: 9px 0; color: #0f172a; border-bottom: 1px solid #f1f5f9;\">" . nl2br(htmlspecialchars($catatanVal)) . "</td></tr>"
            : "";
        $rekomendasiBlock = $rekomendasiVal !== ''
            ? "<tr><td style=\"padding: 9px 0; color: #64748b; width: 170px; vertical-align: top; border-bottom: 1px solid #f1f5f9;\">Rekomendasi Perbaikan</td><td style=\"padding: 9px 0; color: #1e3a8a; border-bottom: 1px solid #f1f5f9;\">" . nl2br(htmlspecialchars($rekomendasiVal)) . "</td></tr>"
            : "";

        $fotoBlock = '';
        if ($hasInline) {
            foreach ($inlineImages as &$imgItem) {
                $imgItem = $this->resizeInlineImage($imgItem, 480);
            }
            unset($imgItem);
            $fotoBlock = "
                <div style=\"margin-top: 18px; padding: 14px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;\">
                    <div style=\"font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 10px;\">Foto Temuan Bahaya:</div>
                    <img src=\"cid:foto_temuan\" alt=\"Foto Temuan Bahaya\" width=\"340\" style=\"width: 340px; max-width: 100%; height: auto; border-radius: 6px; border: 1px solid #cbd5e1; display: block;\">
                </div>";
        } elseif ($fotoUrl !== '') {
            $fotoBlock = "
                <div style=\"margin-top: 18px; padding: 14px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;\">
                    <div style=\"font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 8px;\">Foto Temuan Bahaya:</div>
                    <a href=\"" . htmlspecialchars($fotoUrl) . "\" style=\"color: #2563eb; font-weight: 600; font-size: 13px;\">Klik di sini untuk melihat Foto Temuan</a>
                </div>";
        }

        $actionBtn = '';
        if ($portalUrl !== '') {
            $actionBtn = "
                <table role=\"presentation\" cellspacing=\"0\" cellpadding=\"0\" border=\"0\" align=\"center\" style=\"margin: 22px auto 0;\">
                    <tr>
                        <td bgcolor=\"#2563eb\" style=\"background-color: #2563eb; border-radius: 8px;\">
                            <a href=\"" . htmlspecialchars($portalUrl) . "\" style=\"display: inline-block; padding: 12px 26px; font-family: 'Segoe UI', Arial, sans-serif; font-size: 14px; font-weight: 700; color: #ffffff; text-decoration: none;\">
                                <span style=\"color: #ffffff;\">Buka Hazard History &amp; Upload Bukti Perbaikan</span>
                            </a>
                        </td>
                    </tr>
                </table>";
        }

        $htmlBody = "
        <table role=\"presentation\" width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" border=\"0\" bgcolor=\"#f1f5f9\" style=\"background-color: #f1f5f9; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a;\">
            <tr>
                <td align=\"center\" style=\"padding: 24px 12px;\">
                    <table role=\"presentation\" width=\"640\" cellspacing=\"0\" cellpadding=\"0\" border=\"0\" bgcolor=\"#ffffff\" style=\"max-width: 640px; width: 100%; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;\">
                        <tr>
                            <td bgcolor=\"#0f172a\" style=\"background-color: #0f172a; padding: 22px 26px; color: #ffffff;\">
                                <div style=\"font-size: 12px; color: #cbd5e1; letter-spacing: 0.6px; text-transform: uppercase;\">" . htmlspecialchars($companyLong) . "</div>
                                <div style=\"font-size: 20px; font-weight: 800; color: #ffffff; margin-top: 4px;\">Penugasan Tindak Lanjut Hazard {$labelNomor}</div>
                            </td>
                        </tr>
                        <tr>
                            <td style=\"padding: 24px 26px;\">
                                <p style=\"margin: 0 0 16px; font-size: 14px; color: #334155; line-height: 1.6;\">
                                    Yth. Tim <strong>{$deptPic}</strong>" . ($picName !== '' ? " / {$picName}" : "") . ",<br>
                                    Anda telah ditugaskan sebagai PIC untuk menindaklanjuti temuan bahaya (Hazard Report) berikut:
                                </p>
                                <table width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" border=\"0\" style=\"border-collapse: collapse; font-size: 14px; border-top: 1px solid #e2e8f0;\">
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; width: 170px; border-bottom: 1px solid #f1f5f9;\">Nomor Laporan</td>
                                        <td style=\"padding: 9px 0; font-weight: 700; color: #0f172a; border-bottom: 1px solid #f1f5f9;\">{$labelNomor}</td>
                                    </tr>
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; border-bottom: 1px solid #f1f5f9;\">Tingkat Resiko</td>
                                        <td style=\"padding: 9px 0; border-bottom: 1px solid #f1f5f9;\"><span style=\"display: inline-block; background-color: {$riskBg}; color: #ffffff; font-weight: 700; font-size: 12px; padding: 3px 10px; border-radius: 6px;\">{$risk}</span></td>
                                    </tr>
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; border-bottom: 1px solid #f1f5f9;\">Lokasi / Judul</td>
                                        <td style=\"padding: 9px 0; font-weight: 700; color: #0f172a; border-bottom: 1px solid #f1f5f9;\">{$lokasi}</td>
                                    </tr>
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; vertical-align: top; border-bottom: 1px solid #f1f5f9;\">Deskripsi Bahaya</td>
                                        <td style=\"padding: 9px 0; color: #0f172a; border-bottom: 1px solid #f1f5f9;\">{$deskripsi}</td>
                                    </tr>
                                    {$rekomendasiBlock}
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; border-bottom: 1px solid #f1f5f9;\">Pelapor</td>
                                        <td style=\"padding: 9px 0; color: #0f172a; border-bottom: 1px solid #f1f5f9;\">{$pelapor} ({$nikPelapor}) — {$tglLapor}</td>
                                    </tr>
                                    {$catatanBlock}
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; border-bottom: 1px solid #f1f5f9;\">Perusahaan Terkait</td>
                                        <td style=\"padding: 9px 0; color: #0f172a; border-bottom: 1px solid #f1f5f9;\">{$perusahaan}</td>
                                    </tr>
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; border-bottom: 1px solid #f1f5f9;\">PIC Ditugaskan</td>
                                        <td style=\"padding: 9px 0; color: #0f172a; border-bottom: 1px solid #f1f5f9;\">{$picLine}</td>
                                    </tr>
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; border-bottom: 1px solid #e2e8f0;\">Target Penyelesaian</td>
                                        <td style=\"padding: 9px 0; font-weight: 700; color: #dc2626; border-bottom: 1px solid #e2e8f0;\">{$dueText}</td>
                                    </tr>
                                </table>
                                {$fotoBlock}
                                {$actionBtn}
                                <p style=\"margin: 20px 0 0; font-size: 12px; color: #64748b; text-align: center;\">
                                    Email ini dikirim otomatis oleh {$appShort}. Mohon unggah foto bukti perbaikan sebelum Target Due Date.
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>";

        return $this->send($toEmails, $subject, $htmlBody, $ccEmails, $inlineImages);
    }

    /**
     * Mengirim notifikasi HTML Bukti Perbaikan Hazard Report (Langkah 4) ke PIC dan OHS (adm.ohs@bmcproject.com)
     */
    public function sendHazardRepairNotification(array $report, array $toEmails, array $ccEmails = [], string $portalUrl = '', array $inlineImages = []): array {
        $appShort    = $_SESSION['app_settings']['app_name_short'] ?? 'BMC PORTAL';
        $companyLong = $_SESSION['app_settings']['company_name_long'] ?? 'BMC Project';

        $id          = (int)($report['id'] ?? 0);
        $nomorLap    = trim((string)($report['nomor_laporan'] ?? ''));
        $labelNomor  = $nomorLap !== '' ? "#{$nomorLap}" : "#{$id}";
        $lokasi      = htmlspecialchars((string)($report['lokasi'] ?? '-'));
        $deskripsi   = nl2br(htmlspecialchars((string)($report['deskripsi_temuan'] ?? '-')));
        $tindakan    = nl2br(htmlspecialchars((string)($report['tindakan_perbaikan'] ?? '-')));
        $risk        = htmlspecialchars((string)($report['tingkat_resiko'] ?? 'C'));
        $perusahaan  = htmlspecialchars((string)($report['perusahaan'] ?? '-'));
        $deptPic     = htmlspecialchars((string)($report['pic_departemen'] ?? '-'));
        $repairedBy  = htmlspecialchars((string)($report['repaired_by'] ?? 'PIC'));
        $repairedAt  = !empty($report['repaired_at']) ? date('d M Y H:i', strtotime($report['repaired_at'])) : date('d M Y H:i');
        $dueRaw      = $report['target_due_date'] ?? '';
        $dueText     = $dueRaw ? date('d M Y', strtotime($dueRaw)) : '-';
        $isPending   = !empty($report['is_pending']);
        $fotoUrl     = trim((string)($report['foto_url'] ?? ''));
        $hasInline   = !empty($inlineImages);

        $riskBg = '#059669';
        if (str_contains(strtoupper($risk), 'AA') || str_contains(strtoupper($risk), 'KRITIS')) {
            $riskBg = '#dc2626';
        } elseif (str_contains(strtoupper($risk), 'A') || str_contains(strtoupper($risk), 'TINGGI')) {
            $riskBg = '#ea580c';
        } elseif (str_contains(strtoupper($risk), 'B') || str_contains(strtoupper($risk), 'SEDANG')) {
            $riskBg = '#d97706';
        }

        $headerBg    = $isPending ? '#d97706' : '#059669';
        $headerSub   = $isPending ? '#fef3c7' : '#d1fae5';
        $headerTitle = $isPending ? "Perbaikan Hazard Ditunda (Pending) {$labelNomor}" : "Bukti Perbaikan Hazard {$labelNomor}";
        $subject     = $isPending
            ? "[{$appShort} Hazard {$labelNomor}] Perbaikan Ditunda (Pending) - {$deptPic}"
            : "[{$appShort} Hazard {$labelNomor}] Bukti Perbaikan Dikirim - {$deptPic}";
        $introText   = $isPending
            ? "Perbaikan untuk temuan bahaya (Hazard Report) berikut saat ini berstatus <strong>PENDING (DITUNDA)</strong> dengan catatan kendala dari PIC:"
            : "Bukti perbaikan untuk temuan bahaya (Hazard Report) berikut telah dikirim dan siap diverifikasi (Langkah 5):";
        $tindakanLbl = $isPending ? 'Alasan / Kendala Pending' : 'Tindakan Perbaikan';
        $tindakanClr = $isPending ? '#b45309' : '#059669';
        $btnLabel    = $isPending ? 'Buka Hazard History &amp; Tindak Lanjuti' : 'Buka Hazard History &amp; Verifikasi (Langkah 5)';
        $footerNote  = $isPending
            ? "Email ini dikirim otomatis oleh {$appShort}. Mohon segera selesaikan kendala dan unggah bukti perbaikan sebelum Target Due Date ({$dueText})."
            : "Email ini dikirim otomatis oleh {$appShort}. Tim OHS dapat melakukan verifikasi &amp; penutupan laporan (Langkah 5).";

        $fotoLabel = htmlspecialchars((string)($report['foto_label'] ?? ($isPending ? 'Foto Kondisi / Kendala Pending:' : 'Foto Bukti Perbaikan:')));
        $fotoBlock = '';
        if ($hasInline) {
            foreach ($inlineImages as &$imgItem) {
                $imgItem = $this->resizeInlineImage($imgItem, 480);
            }
            unset($imgItem);
            $fotoBlock = "
                <div style=\"margin-top: 18px; padding: 14px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;\">
                    <div style=\"font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 10px;\">{$fotoLabel}</div>
                    <img src=\"cid:foto_perbaikan\" alt=\"{$fotoLabel}\" width=\"340\" style=\"width: 340px; max-width: 100%; height: auto; border-radius: 6px; border: 1px solid #cbd5e1; display: block;\">
                </div>";
        } elseif ($fotoUrl !== '') {
            $fotoBlock = "
                <div style=\"margin-top: 18px; padding: 14px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;\">
                    <div style=\"font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 8px;\">{$fotoLabel}</div>
                    <a href=\"" . htmlspecialchars($fotoUrl) . "\" style=\"color: #059669; font-weight: 600; font-size: 13px;\">Klik di sini untuk melihat Foto</a>
                </div>";
        }

        $actionBtn = '';
        if ($portalUrl !== '') {
            $actionBtn = "
                <table role=\"presentation\" cellspacing=\"0\" cellpadding=\"0\" border=\"0\" align=\"center\" style=\"margin: 22px auto 0;\">
                    <tr>
                        <td bgcolor=\"{$headerBg}\" style=\"background-color: {$headerBg}; border-radius: 8px;\">
                            <a href=\"" . htmlspecialchars($portalUrl) . "\" style=\"display: inline-block; padding: 12px 26px; font-family: 'Segoe UI', Arial, sans-serif; font-size: 14px; font-weight: 700; color: #ffffff; text-decoration: none;\">
                                <span style=\"color: #ffffff;\">{$btnLabel}</span>
                            </a>
                        </td>
                    </tr>
                </table>";
        }

        $htmlBody = "
        <table role=\"presentation\" width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" border=\"0\" bgcolor=\"#f1f5f9\" style=\"background-color: #f1f5f9; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a;\">
            <tr>
                <td align=\"center\" style=\"padding: 24px 12px;\">
                    <table role=\"presentation\" width=\"640\" cellspacing=\"0\" cellpadding=\"0\" border=\"0\" bgcolor=\"#ffffff\" style=\"max-width: 640px; width: 100%; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;\">
                        <tr>
                            <td bgcolor=\"{$headerBg}\" style=\"background-color: {$headerBg}; padding: 22px 26px; color: #ffffff;\">
                                <div style=\"font-size: 12px; color: {$headerSub}; letter-spacing: 0.6px; text-transform: uppercase;\">" . htmlspecialchars($companyLong) . "</div>
                                <div style=\"font-size: 20px; font-weight: 800; color: #ffffff; margin-top: 4px;\">{$headerTitle}</div>
                            </td>
                        </tr>
                        <tr>
                            <td style=\"padding: 24px 26px;\">
                                <p style=\"margin: 0 0 16px; font-size: 14px; color: #334155; line-height: 1.6;\">
                                    Yth. Tim OHS &amp; PIC Departemen <strong>{$deptPic}</strong>,<br>
                                    {$introText}
                                </p>
                                <table width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" border=\"0\" style=\"border-collapse: collapse; font-size: 14px; border-top: 1px solid #e2e8f0;\">
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; width: 170px; border-bottom: 1px solid #f1f5f9;\">Nomor Laporan</td>
                                        <td style=\"padding: 9px 0; font-weight: 700; color: #0f172a; border-bottom: 1px solid #f1f5f9;\">{$labelNomor}</td>
                                    </tr>
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; border-bottom: 1px solid #f1f5f9;\">Tingkat Resiko</td>
                                        <td style=\"padding: 9px 0; border-bottom: 1px solid #f1f5f9;\"><span style=\"display: inline-block; background-color: {$riskBg}; color: #ffffff; font-weight: 700; font-size: 12px; padding: 3px 10px; border-radius: 6px;\">{$risk}</span></td>
                                    </tr>
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; border-bottom: 1px solid #f1f5f9;\">Lokasi / Judul</td>
                                        <td style=\"padding: 9px 0; font-weight: 700; color: #0f172a; border-bottom: 1px solid #f1f5f9;\">{$lokasi}</td>
                                    </tr>
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; vertical-align: top; border-bottom: 1px solid #f1f5f9;\">Deskripsi Bahaya</td>
                                        <td style=\"padding: 9px 0; color: #0f172a; border-bottom: 1px solid #f1f5f9;\">{$deskripsi}</td>
                                    </tr>
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; vertical-align: top; border-bottom: 1px solid #f1f5f9;\">{$tindakanLbl}</td>
                                        <td style=\"padding: 9px 0; font-weight: 700; color: {$tindakanClr}; border-bottom: 1px solid #f1f5f9;\">{$tindakan}</td>
                                    </tr>
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; border-bottom: 1px solid #f1f5f9;\">Perusahaan / Dept PIC</td>
                                        <td style=\"padding: 9px 0; color: #0f172a; border-bottom: 1px solid #f1f5f9;\">{$perusahaan} / <strong>{$deptPic}</strong></td>
                                    </tr>
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; border-bottom: 1px solid #f1f5f9;\">Target Penyelesaian</td>
                                        <td style=\"padding: 9px 0; font-weight: 700; color: #dc2626; border-bottom: 1px solid #f1f5f9;\">{$dueText}</td>
                                    </tr>
                                    <tr>
                                        <td style=\"padding: 9px 0; color: #64748b; border-bottom: 1px solid #e2e8f0;\">Dikirim Oleh / Waktu</td>
                                        <td style=\"padding: 9px 0; color: #0f172a; border-bottom: 1px solid #e2e8f0;\"><strong>{$repairedBy}</strong> ({$repairedAt})</td>
                                    </tr>
                                </table>
                                {$fotoBlock}
                                {$actionBtn}
                                <p style=\"margin: 20px 0 0; font-size: 12px; color: #64748b; text-align: center;\">
                                    {$footerNote}
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>";

        return $this->send($toEmails, $subject, $htmlBody, $ccEmails, $inlineImages);
    }

    /**
     * Mengecilkan dimensi & ukuran berkas gambar inline agar tampil proporsional di Outlook / email client
     */
    private function resizeInlineImage(array $img, int $maxDim = 480): array {
        if (!function_exists('imagecreatefromstring')) {
            return $img;
        }
        $rawBytes = !empty($img['data'])
            ? $img['data']
            : ((!empty($img['path']) && is_file($img['path']) && is_readable($img['path'])) ? @file_get_contents($img['path']) : false);
        if ($rawBytes === false || $rawBytes === '') {
            return $img;
        }
        $src = @imagecreatefromstring($rawBytes);
        if (!$src) {
            return $img;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= $maxDim && $h <= $maxDim) {
            imagedestroy($src);
            return $img;
        }
        if ($w >= $h) {
            $newW = $maxDim;
            $newH = max(1, (int)round(($h * $maxDim) / $w));
        } else {
            $newH = $maxDim;
            $newW = max(1, (int)round(($w * $maxDim) / $h));
        }
        $dst = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
        ob_start();
        imagejpeg($dst, null, 82);
        $resizedData = ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        if ($resizedData !== false && $resizedData !== '') {
            $img['data'] = $resizedData;
            $img['mime'] = 'image/jpeg';
            $baseName = pathinfo((string)($img['filename'] ?? ($img['name'] ?? ($img['path'] ?? 'foto.jpg'))), PATHINFO_FILENAME);
            $img['filename'] = ($baseName !== '' ? $baseName : 'foto') . '.jpg';
            $img['name'] = $img['filename'];
        }
        return $img;
    }
}
