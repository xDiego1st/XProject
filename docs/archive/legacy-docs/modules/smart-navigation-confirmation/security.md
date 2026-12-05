# Keamanan & Proteksi Open Redirect

Dokumen ini menjelaskan analisis risiko keamanan, validasi URL, pencegahan Open Redirect, perlindungan popup blocker, dan pengamanan kredensial pada modul **Smart Navigation Confirmation**.

---

## 1. Analisis Risiko Keamanan Navigasi

Ketika sistem mengizinkan navigasi dinamis berbasis konfigurasi, terdapat beberapa potensi kerentanan:
1. **Open Redirect Vulnerability**: Manipulasi URL target oleh pihak luar untuk mengarahkan pengguna ke situs phising atau malware.
2. **XSS via URI Scheme**: Eksekusi payload JavaScript melalui scheme berbahaya seperti `javascript:alert(1)` atau `data:text/html,...`.
3. **Popup Blocker Interruption**: Browser memblokir pembukaan tab baru jika dieksekusi secara asinkron (misalnya di dalam callback jaringan atau Promise).
4. **Credential Leak**: Kredensial atau token otorisasi admin bocor ke situs eksternal melalui header Referer.

---

## 2. Mitigasi Teknis yang Diimplementasikan

### A. Validasi Ketat URL Tujuan (`SmartNavigationService::isSafeDestination`)

Sebelum metadata navigasi dikirim ke antarmuka atau dieksekusi, URL divalidasi dengan aturan:

```php
public static function isSafeDestination(string $url): bool
{
    $url = trim($url);
    if (empty($url) || $url === '#') return false;

    // 1. Blokir skema berbahaya
    $lower = strtolower($url);
    if (Str::startsWith($lower, ['javascript:', 'data:', 'vbscript:', 'file:'])) {
        return false;
    }

    // 2. Relative URL internal selalu aman
    if (Str::startsWith($url, '/') && ! Str::startsWith($url, '//')) {
        return true;
    }

    // 3. Validasi host untuk URL absolut
    $parsed = parse_url($url);
    if (! isset($parsed['host'])) return false;

    $appHost = parse_url(config('app.url'), PHP_URL_HOST);
    if (strcasecmp($parsed['host'], (string) $appHost) === 0) return true;

    // Subdomain atau domain uji lokal
    if (Str::endsWith($parsed['host'], '.' . $appHost) || Str::endsWith($parsed['host'], '.test')) {
        return true;
    }

    // Domain eksternal terpercaya yang terdaftar dalam config
    $trustedDomains = config('sidebar.trusted_external_domains', []);
    foreach ($trustedDomains as $domain) {
        if (strcasecmp($parsed['host'], $domain) === 0 || Str::endsWith($parsed['host'], '.' . $domain)) {
            return true;
        }
    }

    return false;
}
```

### B. Proteksi Referrer & Tab Hijacking (`noopener,noreferrer`)

Ketika pengguna memilih tombol "Buka di Tab Baru", eksekusi dilakukan dengan:

```javascript
window.open(url, '_blank', 'noopener,noreferrer');
```

Fungsi:
- `noopener`: Mencegah halaman tujuan mengakses `window.opener`, sehingga tab baru tidak dapat memanipulasi tab admin asli (Tabnabbing).
- `noreferrer`: Mencegah pengiriman header Referer yang mungkin memuat query parameter sensitif admin.

### C. Eksekusi Sinkron Anti-Popup Blocker

Browser modern memblokir `window.open` jika tidak dipicu langsung oleh tindakan klik pengguna (User Gestures).
Pada arsitektur ini:
- Klik tombol "Buka di Tab Baru" memanggil `openNewTab()` secara langsung dan sinkron di thread event listener.
- Tidak ada panggilan API `fetch` atau roundtrip Livewire sebelum `window.open`, menjamin tab baru terbuka dengan mulus tanpa memicu blokir popup browser.

### D. Sanitasi Output JSON

Data metadata yang diinjeksi ke atribut HTML di-encode secara aman menggunakan direktif Blade `@js()` yang menerapkan flag `JSON_HEX_TAG`, `JSON_HEX_APOS`, `JSON_HEX_QUOT`, dan `JSON_HEX_AMP` untuk mencegah injeksi script di atribut tag HTML.
