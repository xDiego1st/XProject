<?php

declare(strict_types=1);

namespace App\Platform\Support;

use App\Platform\Audit\CorrelationContextMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Fault-tolerant, database-independent catalog and context resolver
 * for the XProject / ProjectStarter Premium Error Experience System.
 */
final class ErrorExperienceCatalog
{
    /**
     * Supported HTTP status codes in the error experience system.
     *
     * @var list<int>
     */
    public const SUPPORTED_CODES = [
        400,
        401,
        402,
        403,
        404,
        405,
        408,
        419,
        422,
        429,
        500,
        501,
        502,
        503,
        504,
    ];

    /**
     * Resolve full safe view payload for any HTTP status code without touching the database.
     *
     * @return array<string, mixed>
     */
    public static function resolve(int $status, ?Throwable $exception = null, ?Request $request = null): array
    {
        $resolvedStatus = in_array($status, self::SUPPORTED_CODES, true) ? $status : 500;
        $req = $request ?? (app()->bound('request') ? request() : null);

        $definition = self::definitions()[$resolvedStatus];
        $theme = self::themeTokens()[$definition['theme']] ?? self::themeTokens()['indigo'];

        $isPreRenderContext = self::isPreRenderContext($resolvedStatus, $req);
        $isAuthenticated = $isPreRenderContext ? false : self::detectSafeAuth();

        $retryAfterSeconds = self::extractRetryAfterSeconds($resolvedStatus, $exception);
        $maintenanceNotice = $resolvedStatus === 503
            ? self::extractMaintenanceNotice($exception)
            : null;

        $correlationId = self::extractCorrelationId($req, $isPreRenderContext);
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        $appName = (string) config('platform.name', config('app.name', 'ProjectStarter'));
        $appTagline = (string) config('platform.tagline', 'Enterprise Application Platform Foundation');
        $supportEmail = self::resolveSupportEmail();

        $tr = static function (string $key, string $fallback): string {
            try {
                if (function_exists('app') && app()->bound('translator')) {
                    $translated = __($key);
                    if (is_string($translated) && $translated !== $key) {
                        return $translated;
                    }
                }
            } catch (Throwable) {
                // Zero-DB fault-tolerant fallback
            }

            return $fallback;
        };

        return [
            'status' => $resolvedStatus,
            'label' => $definition['label'],
            'category' => $tr("errors.catalog.{$resolvedStatus}.category", (string) $definition['category']),
            'eyebrow' => $definition['eyebrow'],
            'headline' => $definition['headline'],
            'description' => $tr("errors.catalog.{$resolvedStatus}.description", (string) $definition['description']),
            'reassurance' => $tr("errors.catalog.{$resolvedStatus}.reassurance", (string) $definition['reassurance']),
            'mascot' => $definition['mascot'],
            'mascotAlt' => $definition['mascot_alt'],
            'themeKey' => $definition['theme'],
            'theme' => $theme,
            'hints' => $definition['hints'],
            'actions' => self::buildRecoveryActions($resolvedStatus, $isAuthenticated, $req),
            'supportLinks' => self::buildSupportLinks($resolvedStatus, $supportEmail),
            'retryAfterSeconds' => $retryAfterSeconds,
            'maintenanceNotice' => $maintenanceNotice,
            'referenceId' => $correlationId,
            'referenceShort' => $correlationId ? self::formatShortReference($correlationId) : null,
            'timestamp' => now($timezone)->format('d M Y, H:i:s'),
            'timezone' => $timezone,
            'appName' => $appName,
            'appTagline' => $appTagline,
            'isAuthenticated' => $isAuthenticated,
            'isDarkCookie' => self::detectInitialDarkMode($req),
            'requestMethod' => ($req && ! $isPreRenderContext) ? strtoupper($req->method()) : null,
            'safePath' => ($req && ! $isPreRenderContext) ? self::sanitizeDisplayPath($req->path()) : null,
        ];
    }

    /**
     * All 15 tailored HTTP error definitions.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            400 => [
                'label' => 'Bad Request',
                'category' => 'Permintaan Tidak Valid',
                'eyebrow' => 'CLIENT REQUEST CHECK',
                'headline' => "Something Doesn't Look Right",
                'description' => 'Server tidak dapat memahami atau memproses permintaan yang dikirimkan karena format parameter atau struktur tautan tidak sesuai.',
                'reassurance' => 'Tenang — data akun Anda tetap aman. Cukup periksa kembali alamat tautan atau ulangi tindakan dari halaman sebelumnya.',
                'mascot' => 'confused',
                'mascot_alt' => 'XBot memeriksa dokumen permintaan dengan ekspresi heran',
                'theme' => 'amber',
                'hints' => [
                    'Periksa kembali format alamat URL dan parameter yang dikirimkan.',
                    'Kembali ke halaman sebelumnya lalu ulangi pengisian atau navigasi.',
                    'Jika masalah muncul setelah mengklik tautan lama, buka ulang dari menu utama.',
                ],
            ],
            401 => [
                'label' => 'Unauthorized',
                'category' => 'Autentikasi Diperlukan',
                'eyebrow' => 'IDENTITY VERIFICATION',
                'headline' => 'Your Session Needs Attention',
                'description' => 'Halaman atau sumber daya ini memerlukan verifikasi identitas terlebih dahulu sebelum dapat diakses.',
                'reassurance' => 'Silakan masuk menggunakan kredensial akun Anda untuk melanjutkan aktivitas dengan aman.',
                'mascot' => 'identity',
                'mascot_alt' => 'XBot memegang kartu identitas digital di depan gerbang autentikasi',
                'theme' => 'blue',
                'hints' => [
                    'Masuk kembali melalui halaman Sign In resmi aplikasi.',
                    'Pastikan cookie browser aktif agar sesi masuk dapat disimpan.',
                    'Kembali ke halaman sebelumnya jika Anda membuka tautan ini secara tidak sengaja.',
                ],
            ],
            402 => [
                'label' => 'Payment Required',
                'category' => 'Aktivasi Layanan Diperlukan',
                'eyebrow' => 'SUBSCRIPTION GATE',
                'headline' => 'Activation Is Required to Continue',
                'description' => 'Fitur atau kapasitas layanan yang Anda akses memerlukan aktivasi paket atau penyesuaian kuota terlebih dahulu.',
                'reassurance' => 'Hubungi administrator platform untuk meninjau status langganan atau aktivasi modul ini.',
                'mascot' => 'identity',
                'mascot_alt' => 'XBot menampilkan kartu akses layanan premium',
                'theme' => 'amber',
                'hints' => [
                    'Periksa status aktivasi modul atau paket layanan bersama administrator.',
                    'Kembali ke dasbor utama untuk mengakses fitur lain yang sudah aktif.',
                    'Simpan kode referensi di bawah saat menghubungi tim dukungan.',
                ],
            ],
            403 => [
                'label' => 'Forbidden',
                'category' => 'Akses Terbatas',
                'eyebrow' => 'ACCESS CONTROL SHIELD',
                'headline' => 'This Area Is Restricted',
                'description' => 'Anda tidak memiliki izin yang diperlukan untuk melihat halaman atau menjalankan tindakan pada sumber daya ini.',
                'reassurance' => 'Pembatasan ini diterapkan demi menjaga keamanan data. Hak akses hanya dapat ditentukan oleh SUPER-ADMIN.',
                'mascot' => 'guardian',
                'mascot_alt' => 'XBot menjaga gerbang akses dengan perisai keamanan berwarna amber',
                'theme' => 'amber',
                'hints' => [
                    'Pastikan Anda masuk menggunakan akun yang tepat untuk ruang kerja ini.',
                    'Hubungi SUPER-ADMIN apabila peran kerja Anda memerlukan penyesuaian hak akses.',
                    'Kembali ke halaman sebelumnya atau lanjutkan pekerjaan melalui dasbor utama.',
                ],
            ],
            404 => [
                'label' => 'Not Found',
                'category' => 'Halaman Tidak Ditemukan',
                'eyebrow' => 'DIGITAL SPACE EXPLORER',
                'headline' => 'Lost in the Digital Space?',
                'description' => 'Halaman yang Anda cari tidak ditemukan, mungkin telah dipindahkan ke alamat baru, atau sudah tidak tersedia lagi.',
                'reassurance' => 'Jangan khawatir — XBot siap memandu Anda kembali ke jalur yang tepat dalam satu klik.',
                'mascot' => 'explorer',
                'mascot_alt' => 'XBot mencari halaman yang hilang menggunakan kaca pembesar futuristik',
                'theme' => 'indigo',
                'hints' => [
                    'Periksa kembali ejaan alamat URL pada bilah alamat browser Anda.',
                    'Kembali ke halaman sebelumnya untuk memilih menu atau tautan yang valid.',
                    'Buka dasbor atau beranda utama untuk menelusuri modul yang tersedia.',
                ],
            ],
            405 => [
                'label' => 'Method Not Allowed',
                'category' => 'Metode Tidak Didukung',
                'eyebrow' => 'REQUEST PATHWAY MISMATCH',
                'headline' => "This Action Isn't Supported",
                'description' => 'Metode permintaan HTTP yang digunakan tidak didukung oleh alamat tujuan yang sedang Anda buka.',
                'reassurance' => 'Biasanya hal ini terjadi ketika alamat formulir dibuka langsung di browser. Gunakan tombol navigasi resmi di dalam aplikasi.',
                'mascot' => 'method',
                'mascot_alt' => 'XBot menampilkan simbol jalur metode permintaan yang tidak cocok',
                'theme' => 'purple',
                'hints' => [
                    'Hindari membuka alamat pemrosesan formulir secara langsung melalui bilah URL.',
                    'Kembali ke halaman sebelumnya dan gunakan tombol aksi resmi pada antarmuka.',
                    'Buka beranda atau dasbor aplikasi untuk memulai ulang alur kerja.',
                ],
            ],
            408 => [
                'label' => 'Request Timeout',
                'category' => 'Batas Waktu Permintaan Habis',
                'eyebrow' => 'CONNECTION PATIENCE',
                'headline' => 'The Request Timed Out',
                'description' => 'Server menunggu terlalu lama untuk menerima kelengkapan permintaan dari perangkat Anda sebelum koneksi ditutup otomatis.',
                'reassurance' => 'Koneksi jaringan yang melambat sering menyebabkan kondisi ini. Periksa koneksi internet Anda lalu coba kirim ulang.',
                'mascot' => 'timeout-client',
                'mascot_alt' => 'XBot memperhatikan jam pasir digital yang kehabisan waktu',
                'theme' => 'cyan',
                'hints' => [
                    'Pastikan koneksi internet perangkat Anda dalam kondisi stabil.',
                    'Muat ulang halaman atau coba ulangi tindakan beberapa saat lagi.',
                    'Jika mengunggah berkas berukuran besar, pastikan ukuran berkas sesuai ketentuan.',
                ],
            ],
            419 => [
                'label' => 'Page Expired',
                'category' => 'Sesi Halaman Berakhir',
                'eyebrow' => 'SESSION SECURITY TOKEN',
                'headline' => 'Your Session Has Expired',
                'description' => 'Halaman telah terbuka terlalu lama atau token keamanan sesi Anda telah kedaluwarsa demi melindungi akun Anda.',
                'reassurance' => 'Muat ulang halaman untuk mendapatkan token sesi baru. Data formulir yang belum sempat dikirim mungkin perlu diisi ulang.',
                'mascot' => 'expired',
                'mascot_alt' => 'XBot melihat jam digital yang menandakan sesi telah berakhir',
                'theme' => 'amber',
                'hints' => [
                    'Klik tombol Muat Ulang Halaman untuk memperbarui token keamanan secara otomatis.',
                    'Jika sesi akun ikut berakhir, masuk kembali melalui halaman Sign In.',
                    'Periksa kembali isian formulir Anda sebelum mengirimkannya kembali.',
                ],
            ],
            422 => [
                'label' => 'Unprocessable Entity',
                'category' => 'Data Tidak Dapat Diproses',
                'eyebrow' => 'DATA VALIDATION CHECK',
                'headline' => "We Couldn't Process That Request",
                'description' => 'Permintaan Anda diterima oleh server, tetapi beberapa data yang dikirimkan belum memenuhi aturan validasi yang berlaku.',
                'reassurance' => 'Kembali ke formulir sebelumnya untuk meninjau kelengkapan dan kesesuaian format data yang Anda masukkan.',
                'mascot' => 'validation',
                'mascot_alt' => 'XBot memeriksa daftar validasi formulir digital',
                'theme' => 'purple',
                'hints' => [
                    'Periksa kolom wajib isi, format tanggal, email, atau angka pada formulir.',
                    'Kembali ke halaman sebelumnya lalu kirim ulang setelah data diperbaiki.',
                    'Pastikan berkas lampiran sesuai dengan jenis dan batas ukuran yang didukung.',
                ],
            ],
            429 => [
                'label' => 'Too Many Requests',
                'category' => 'Batas Laju Permintaan',
                'eyebrow' => 'RATE LIMIT PROTECTION',
                'headline' => "Let's Take a Little Break",
                'description' => 'Terlalu banyak permintaan dikirim dalam waktu singkat. Sistem menahan sementara permintaan berikutnya untuk menjaga stabilitas layanan.',
                'reassurance' => 'Ambil jeda sebentar — akses Anda akan kembali normal segera setelah masa tunggu berakhir.',
                'mascot' => 'cooldown',
                'mascot_alt' => 'XBot beristirahat dengan tenang saat sistem melakukan jeda sementara',
                'theme' => 'purple',
                'hints' => [
                    'Tunggu beberapa saat sebelum memuat ulang halaman atau mengirim permintaan lagi.',
                    'Hindari menekan tombol kirim atau menyegarkan halaman berkali-kali secara cepat.',
                    'Kembali ke halaman sebelumnya jika Anda tidak sedang melakukan tindakan berulang.',
                ],
            ],
            500 => [
                'label' => 'Internal Server Error',
                'category' => 'Gangguan Internal Sistem',
                'eyebrow' => 'SYSTEM RECOVERY MODE',
                'headline' => 'Something Went Wrong',
                'description' => 'Terjadi kendala internal yang tidak terduga saat server memproses permintaan Anda. Layanan tidak dapat menyelesaikan permintaan kali ini.',
                'reassurance' => 'Kejadian ini tidak disebabkan oleh perangkat Anda. Coba kembali beberapa saat lagi atau bagikan kode referensi di bawah kepada tim teknis.',
                'mascot' => 'repair',
                'mascot_alt' => 'XBot sedang memperbaiki modul sistem inti dengan peralatan diagnostik',
                'theme' => 'rose',
                'hints' => [
                    'Tunggu beberapa detik lalu klik Muat Ulang Halaman untuk mencoba kembali.',
                    'Kembali ke dasbor atau halaman utama untuk melanjutkan aktivitas lainnya.',
                    'Salin Kode Referensi di bawah dan lampirkan saat menghubungi administrator bila kendala berulang.',
                ],
            ],
            501 => [
                'label' => 'Not Implemented',
                'category' => 'Fitur Belum Tersedia',
                'eyebrow' => 'CAPABILITY BLUEPRINT',
                'headline' => 'This Capability Is Not Available Yet',
                'description' => 'Server belum mendukung atau belum menyediakan fungsionalitas yang diminta untuk operasi ini.',
                'reassurance' => 'Gunakan menu dan fitur aktif yang tersedia di dalam aplikasi, atau hubungi administrator untuk informasi pembaruan fitur.',
                'mascot' => 'blueprint',
                'mascot_alt' => 'XBot mengamati cetak biru fitur yang sedang dirancang',
                'theme' => 'indigo',
                'hints' => [
                    'Kembali ke halaman sebelumnya atau pilih modul lain yang sudah tersedia.',
                    'Periksa kembali apakah Anda mengakses fitur yang memang sedang dikembangkan.',
                    'Hubungi administrator jika Anda memerlukan klarifikasi mengenai dukungan fitur ini.',
                ],
            ],
            502 => [
                'label' => 'Bad Gateway',
                'category' => 'Gangguan Jalur Layanan',
                'eyebrow' => 'UPSTREAM BRIDGE CHECK',
                'headline' => 'We Lost Connection Somewhere',
                'description' => 'Terjadi gangguan komunikasi antara gerbang server dan layanan pendukung di belakangnya sehingga respons valid belum diterima.',
                'reassurance' => 'Gangguan antar-layanan biasanya bersifat sementara. Coba muat ulang halaman dalam beberapa saat.',
                'mascot' => 'gateway',
                'mascot_alt' => 'XBot menghubungkan kembali dua node server yang terputus',
                'theme' => 'rose',
                'hints' => [
                    'Tunggu beberapa detik kemudian klik Muat Ulang Halaman.',
                    'Periksa status kesiapan layanan atau kembali ke halaman utama.',
                    'Sertakan Kode Referensi apabila gangguan berlangsung lebih dari beberapa menit.',
                ],
            ],
            503 => [
                'label' => 'Service Unavailable',
                'category' => 'Pemeliharaan & Ketersediaan',
                'eyebrow' => 'PLATFORM MAINTENANCE',
                'headline' => "We'll Be Back Shortly",
                'description' => 'Layanan untuk sementara tidak dapat diakses karena sistem sedang menjalani pemeliharaan terjadwal atau pemulihan kapasitas.',
                'reassurance' => 'Seluruh data Anda tetap tersimpan dengan aman. Anda dapat memuat ulang halaman ini secara berkala untuk memeriksa ketersediaan layanan.',
                'mascot' => 'maintenance',
                'mascot_alt' => 'XBot melakukan pemeliharaan sistem dengan kunci pas dan roda gigi digital',
                'theme' => 'cyan',
                'hints' => [
                    'Tunggu beberapa saat lalu tekan Muat Ulang Halaman untuk memeriksa apakah layanan sudah kembali aktif.',
                    'Pantau pengumuman resmi dari administrator mengenai jadwal pemeliharaan.',
                    'Hindari mengirimkan ulang formulir transaksi hingga layanan kembali normal.',
                ],
            ],
            504 => [
                'label' => 'Gateway Timeout',
                'category' => 'Waktu Tunggu Layanan Habis',
                'eyebrow' => 'UPSTREAM RESPONSE TIMEOUT',
                'headline' => 'That Took Longer Than Expected',
                'description' => 'Layanan pendukung membutuhkan waktu terlalu lama untuk merespons permintaan Anda sehingga batas waktu tunggu terlampaui.',
                'reassurance' => 'Tunggu sejenak sebelum mencoba kembali agar beban antrean server mereda.',
                'mascot' => 'gateway-timeout',
                'mascot_alt' => 'XBot menunggu sinyal respons dari server yang melambat',
                'theme' => 'blue',
                'hints' => [
                    'Tunggu beberapa detik lalu muat ulang halaman untuk mencoba permintaan kembali.',
                    'Jika Anda menjalankan ekspor atau proses data besar, perkecil rentang filter Anda.',
                    'Bagikan Kode Referensi kepada administrator jika batas waktu terus terlampaui.',
                ],
            ],
        ];
    }

    /**
     * Semantic color palettes harmonized for Light Mode & Dark Mode.
     *
     * @return array<string, array<string, string>>
     */
    private static function themeTokens(): array
    {
        return [
            'indigo' => [
                'accent' => '#4f46e5',
                'accent_light' => '#6366f1',
                'accent_soft_light' => 'rgba(79, 70, 229, 0.10)',
                'accent_soft_dark' => 'rgba(129, 140, 248, 0.16)',
                'accent_border_light' => 'rgba(79, 70, 229, 0.24)',
                'accent_border_dark' => 'rgba(165, 180, 252, 0.30)',
                'accent_text_light' => '#3730a3',
                'accent_text_dark' => '#c7d2fe',
                'blob_1' => 'rgba(99, 102, 241, 0.24)',
                'blob_2' => 'rgba(56, 189, 248, 0.18)',
                'grad_from' => '#4f46e5',
                'grad_to' => '#7c3aed',
                'visor_glow' => '#818cf8',
                'beacon' => '#6366f1',
            ],
            'blue' => [
                'accent' => '#2563eb',
                'accent_light' => '#3b82f6',
                'accent_soft_light' => 'rgba(37, 99, 235, 0.10)',
                'accent_soft_dark' => 'rgba(96, 165, 250, 0.16)',
                'accent_border_light' => 'rgba(37, 99, 235, 0.24)',
                'accent_border_dark' => 'rgba(147, 197, 253, 0.30)',
                'accent_text_light' => '#1d4ed8',
                'accent_text_dark' => '#bfdbfe',
                'blob_1' => 'rgba(59, 130, 246, 0.24)',
                'blob_2' => 'rgba(6, 182, 212, 0.18)',
                'grad_from' => '#2563eb',
                'grad_to' => '#0284c7',
                'visor_glow' => '#60a5fa',
                'beacon' => '#3b82f6',
            ],
            'amber' => [
                'accent' => '#d97706',
                'accent_light' => '#f59e0b',
                'accent_soft_light' => 'rgba(217, 119, 6, 0.11)',
                'accent_soft_dark' => 'rgba(251, 191, 36, 0.16)',
                'accent_border_light' => 'rgba(217, 119, 6, 0.28)',
                'accent_border_dark' => 'rgba(252, 211, 77, 0.32)',
                'accent_text_light' => '#b45309',
                'accent_text_dark' => '#fde68a',
                'blob_1' => 'rgba(245, 158, 11, 0.22)',
                'blob_2' => 'rgba(249, 115, 22, 0.16)',
                'grad_from' => '#d97706',
                'grad_to' => '#ea580c',
                'visor_glow' => '#fbbf24',
                'beacon' => '#f59e0b',
            ],
            'purple' => [
                'accent' => '#7c3aed',
                'accent_light' => '#a855f7',
                'accent_soft_light' => 'rgba(124, 58, 237, 0.10)',
                'accent_soft_dark' => 'rgba(192, 132, 252, 0.16)',
                'accent_border_light' => 'rgba(124, 58, 237, 0.24)',
                'accent_border_dark' => 'rgba(216, 180, 254, 0.30)',
                'accent_text_light' => '#6d28d9',
                'accent_text_dark' => '#e9d5ff',
                'blob_1' => 'rgba(168, 85, 247, 0.23)',
                'blob_2' => 'rgba(245, 158, 11, 0.15)',
                'grad_from' => '#7c3aed',
                'grad_to' => '#9333ea',
                'visor_glow' => '#c084fc',
                'beacon' => '#a855f7',
            ],
            'rose' => [
                'accent' => '#e11d48',
                'accent_light' => '#f43f5e',
                'accent_soft_light' => 'rgba(225, 29, 72, 0.10)',
                'accent_soft_dark' => 'rgba(251, 113, 133, 0.16)',
                'accent_border_light' => 'rgba(225, 29, 72, 0.26)',
                'accent_border_dark' => 'rgba(253, 164, 175, 0.32)',
                'accent_text_light' => '#be123c',
                'accent_text_dark' => '#fecdd3',
                'blob_1' => 'rgba(244, 63, 94, 0.22)',
                'blob_2' => 'rgba(251, 146, 60, 0.16)',
                'grad_from' => '#e11d48',
                'grad_to' => '#be123c',
                'visor_glow' => '#fb7185',
                'beacon' => '#f43f5e',
            ],
            'cyan' => [
                'accent' => '#0891b2',
                'accent_light' => '#06b6d4',
                'accent_soft_light' => 'rgba(8, 145, 178, 0.10)',
                'accent_soft_dark' => 'rgba(34, 211, 238, 0.16)',
                'accent_border_light' => 'rgba(8, 145, 178, 0.26)',
                'accent_border_dark' => 'rgba(103, 232, 249, 0.32)',
                'accent_text_light' => '#0e7490',
                'accent_text_dark' => '#a5f3fc',
                'blob_1' => 'rgba(6, 182, 212, 0.22)',
                'blob_2' => 'rgba(59, 130, 246, 0.17)',
                'grad_from' => '#0284c7',
                'grad_to' => '#0891b2',
                'visor_glow' => '#22d3ee',
                'beacon' => '#06b6d4',
            ],
        ];
    }

    /**
     * Build smart contextual recovery buttons using only verified routes.
     *
     * @return list<array<string, mixed>>
     */
    private static function buildRecoveryActions(int $status, bool $isAuthenticated, ?Request $request): array
    {
        $dashboardUrl = $isAuthenticated ? self::safeRoute('admin.dashboard') : null;
        $homeUrl = self::safeRoute('home') ?? url('/');
        $loginUrl = self::safeRoute('login');
        $healthUrl = self::safeRoute('health.liveness');
        $previousUrl = self::resolveSafePreviousUrl($request, $dashboardUrl ?? $homeUrl);

        $tr = static function (string $key, string $fallback): string {
            try {
                if (function_exists('app') && app()->bound('translator')) {
                    $translated = __($key);
                    if (is_string($translated) && $translated !== $key) {
                        return $translated;
                    }
                }
            } catch (Throwable) {
                // Zero-DB fault-tolerant fallback
            }

            return $fallback;
        };

        $primaryHomeTarget = $dashboardUrl ?? $homeUrl;
        $primaryHomeLabel = $dashboardUrl
            ? $tr('errors.recovery.dashboard', 'Buka Dasbor')
            : $tr('errors.recovery.home', 'Ke Beranda');
        $primaryHomeIcon = $dashboardUrl ? 'dashboard' : 'home';

        $actions = match ($status) {
            401 => array_values(array_filter([
                $loginUrl ? [
                    'label' => $tr('errors.recovery.sign_in', 'Masuk (Sign In)'),
                    'href' => $loginUrl,
                    'variant' => 'primary',
                    'icon' => 'login',
                    'action' => 'link',
                ] : [
                    'label' => $primaryHomeLabel,
                    'href' => $primaryHomeTarget,
                    'variant' => 'primary',
                    'icon' => $primaryHomeIcon,
                    'action' => 'link',
                ],
                [
                    'label' => $tr('errors.recovery.back', 'Kembali ke Halaman Sebelumnya'),
                    'href' => $previousUrl,
                    'variant' => 'secondary',
                    'icon' => 'back',
                    'action' => 'back',
                ],
            ])),
            419 => array_values(array_filter([
                [
                    'label' => $tr('errors.recovery.reload', 'Muat Ulang Halaman'),
                    'href' => $request?->fullUrl() ?? $homeUrl,
                    'variant' => 'primary',
                    'icon' => 'refresh',
                    'action' => 'reload',
                ],
                $loginUrl && ! $isAuthenticated ? [
                    'label' => $tr('errors.recovery.sign_in', 'Kembali ke Halaman Login'),
                    'href' => $loginUrl,
                    'variant' => 'secondary',
                    'icon' => 'login',
                    'action' => 'link',
                ] : [
                    'label' => $primaryHomeLabel,
                    'href' => $primaryHomeTarget,
                    'variant' => 'secondary',
                    'icon' => $primaryHomeIcon,
                    'action' => 'link',
                ],
            ])),
            408, 429, 500, 502, 504 => [
                [
                    'label' => $tr('errors.recovery.reload', 'Coba Muat Ulang'),
                    'href' => $request?->fullUrl() ?? $primaryHomeTarget,
                    'variant' => 'primary',
                    'icon' => 'refresh',
                    'action' => 'reload',
                ],
                [
                    'label' => $primaryHomeLabel,
                    'href' => $primaryHomeTarget,
                    'variant' => 'secondary',
                    'icon' => $primaryHomeIcon,
                    'action' => 'link',
                ],
            ],
            503 => array_values(array_filter([
                [
                    'label' => $tr('errors.recovery.reload', 'Muat Ulang Halaman'),
                    'href' => $homeUrl,
                    'variant' => 'primary',
                    'icon' => 'refresh',
                    'action' => 'reload',
                ],
                $healthUrl ? [
                    'label' => 'Cek Status Layanan',
                    'href' => $healthUrl,
                    'variant' => 'secondary',
                    'icon' => 'status',
                    'action' => 'link',
                ] : null,
            ])),
            default => [
                [
                    'label' => $primaryHomeLabel,
                    'href' => $primaryHomeTarget,
                    'variant' => 'primary',
                    'icon' => $primaryHomeIcon,
                    'action' => 'link',
                ],
                [
                    'label' => $tr('errors.recovery.back', 'Kembali'),
                    'href' => $previousUrl,
                    'variant' => 'secondary',
                    'icon' => 'back',
                    'action' => 'back',
                ],
            ],
        };

        return $actions;
    }

    /**
     * Build safe support links using only real routes or configured mail address.
     *
     * @return list<array{label: string, href: string, external: bool}>
     */
    private static function buildSupportLinks(int $status, ?string $supportEmail): array
    {
        $links = [];

        if ($status !== 503) {
            $healthUrl = self::safeRoute('health.liveness');
            if ($healthUrl !== null) {
                $links[] = [
                    'label' => 'Status Sistem',
                    'href' => $healthUrl,
                    'external' => false,
                ];
            }
        }

        if ($supportEmail !== null) {
            $links[] = [
                'label' => 'Hubungi Dukungan',
                'href' => 'mailto:'.$supportEmail.'?subject='.rawurlencode('Bantuan Error HTTP '.$status),
                'external' => false,
            ];
        }

        return $links;
    }

    private static function safeRoute(string $name): ?string
    {
        try {
            if (Route::has($name)) {
                return route($name);
            }
        } catch (Throwable) {
            // Route collection unavailable or misconfigured
        }

        return null;
    }

    private static function resolveSafePreviousUrl(?Request $request, string $fallback): string
    {
        try {
            $previous = url()->previous();
            if (! is_string($previous) || $previous === '') {
                return $fallback;
            }

            if ($request && $previous === $request->fullUrl()) {
                return $fallback;
            }

            $prevHost = parse_url($previous, PHP_URL_HOST);
            $appHost = $request ? $request->getHost() : parse_url((string) config('app.url'), PHP_URL_HOST);

            if (is_string($prevHost) && is_string($appHost) && strcasecmp($prevHost, $appHost) === 0) {
                return $previous;
            }
        } catch (Throwable) {
            // Fall through safely
        }

        return $fallback;
    }

    private static function isPreRenderContext(int $status, ?Request $request): bool
    {
        if ($status === 503 && app()->isDownForMaintenance()) {
            return true;
        }

        if ($status === 503 && $request === null) {
            return true;
        }

        return false;
    }

    private static function detectSafeAuth(): bool
    {
        try {
            if (! app()->bound('auth')) {
                return false;
            }

            return auth()->guard()->hasUser() || auth()->check();
        } catch (Throwable) {
            // Database or session store might be unavailable during 500/503
            return false;
        }
    }

    private static function extractRetryAfterSeconds(int $status, ?Throwable $exception): ?int
    {
        if (! in_array($status, [429, 503], true)) {
            return null;
        }

        if ($exception instanceof HttpExceptionInterface) {
            foreach ($exception->getHeaders() as $header => $value) {
                if (strcasecmp((string) $header, 'Retry-After') === 0) {
                    $raw = is_array($value) ? ($value[0] ?? null) : $value;
                    if (is_numeric($raw) && (int) $raw > 0) {
                        return (int) $raw;
                    }
                }
            }
        }

        if ($status === 503) {
            $down = self::readMaintenancePayload();
            if (isset($down['retry']) && is_numeric($down['retry']) && (int) $down['retry'] > 0) {
                return (int) $down['retry'];
            }
        }

        return null;
    }

    private static function extractMaintenanceNotice(?Throwable $exception): ?string
    {
        $down = self::readMaintenancePayload();
        $configured = isset($down['message']) && is_string($down['message'])
            ? self::sanitizePublicMessage($down['message'])
            : null;

        if ($configured !== null) {
            return $configured;
        }

        if ($exception instanceof HttpExceptionInterface) {
            return self::sanitizePublicMessage($exception->getMessage());
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function readMaintenancePayload(): array
    {
        try {
            $path = storage_path('framework/down');
            if (! is_file($path) || ! is_readable($path)) {
                return [];
            }

            $decoded = json_decode((string) file_get_contents($path), true);

            return is_array($decoded) ? $decoded : [];
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Filter out any message that could contain sensitive technical internals.
     */
    public static function sanitizePublicMessage(?string $message): ?string
    {
        $clean = trim(strip_tags((string) $message));
        if ($clean === '' || strlen($clean) > 240) {
            return null;
        }

        $forbiddenPatterns = [
            '/SQLSTATE/i',
            '/SELECT\s+.+\s+FROM/i',
            '/INSERT\s+INTO/i',
            '/UPDATE\s+.+\s+SET/i',
            '/Stack trace/i',
            '/\.php\b/i',
            '/\/var\/|\/Users\/|\/home\/|C:\\\\/i',
            '/APP_KEY|DB_PASSWORD|SECRET|TOKEN=/i',
            '/Exception/i',
        ];

        foreach ($forbiddenPatterns as $pattern) {
            if (preg_match($pattern, $clean) === 1) {
                return null;
            }
        }

        return $clean;
    }

    private static function extractCorrelationId(?Request $request, bool $isPreRender): ?string
    {
        if ($isPreRender) {
            return null;
        }

        try {
            return CorrelationContextMiddleware::currentId($request);
        } catch (Throwable) {
            return null;
        }
    }

    private static function formatShortReference(string $uuid): string
    {
        $compact = strtoupper(str_replace('-', '', $uuid));

        return 'REF-'.substr($compact, 0, 4).'-'.substr($compact, 4, 4);
    }

    private static function resolveSupportEmail(): ?string
    {
        $address = trim((string) config('mail.from.address', ''));
        if ($address === '' || ! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        if (str_ends_with(strtolower($address), '@example.com')) {
            return null;
        }

        return $address;
    }

    private static function detectInitialDarkMode(?Request $request): bool
    {
        try {
            $rawTheme = $request?->cookie('trezo_theme')
                ?: $request?->cookie('dashlite_theme')
                ?: $request?->cookie('app_theme')
                ?: ($_COOKIE['trezo_theme'] ?? $_COOKIE['dashlite_theme'] ?? $_COOKIE['app_theme'] ?? null);

            if (is_string($rawTheme) && in_array($rawTheme, ['dark', 'light'], true)) {
                return $rawTheme === 'dark';
            }
        } catch (Throwable) {
            // Fall back to light before synchronous JS checks localStorage/media query
        }

        return false;
    }

    private static function sanitizeDisplayPath(string $path): ?string
    {
        $clean = '/'.ltrim(trim($path), '/');
        if (strlen($clean) > 64) {
            $clean = substr($clean, 0, 61).'...';
        }

        // Never expose secret bypass tokens or long opaque strings
        if (preg_match('/[A-Fa-f0-9]{24,}/', $clean) === 1) {
            return null;
        }

        return $clean;
    }
}
