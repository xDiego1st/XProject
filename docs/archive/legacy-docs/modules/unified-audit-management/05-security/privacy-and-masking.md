# Privacy, PII Protection & Sensitive Data Masking

> **Modul**: Unified Audit & User Activity Management  
> **Kepatuhan Regulasi**: UU No. 27 Tahun 2022 (Pelindungan Data Pribadi / UU PDP)  

---

## 1. Prinsip Minimalisasi Data & Sensor Sensitif

Sesuai Pasal 16 UU PDP, pemrosesan data pribadi wajib mematuhi asas minimalisasi data. Log audit **bertujuan mencatat kejadian (*who did what*), BUKAN menimbun data rahasia (*credentials harvesting*)**.

---

## 2. Daftar Kunci Terlarang Masuk Log (Blacklisted Sensitive Keys)

Seluruh payload request atau perubahan model yang memuat kunci-kunci berikut **wajib disensor atau dibuang secara permanen** sebelum masuk ke database audit:

```php
protected const BLACKLISTED_SENSITIVE_KEYS = [
    // Kredensial & Autentikasi
    'password',
    'password_confirmation',
    'current_password',
    'passphrase',
    'pin',
    'auth_pin',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'remember_token',
    'session_token',
    'secret',
    
    // API & Otorisasi
    'access_token',
    'refresh_token',
    'api_key',
    'private_key',
    'signature_secret',
    'bearer_token',
    
    // Finansial & Pembayaran
    'card_number',
    'cvv',
    'cvc',
    'otp',
    'bank_account_number',
];
```

---

## 3. Masking Sebagian untuk Data Kependudukan (Partial PII Masking)

Untuk data kependudukan warga Kota Pekanbaru yang tersimpan dalam permohonan surat:

| Jenis Data | Format Asli | Format Disensor pada Log Audit | Pola Regulasi |
|---|---|---|---|
| **NIK (16 Digit)** | `1471012508900001` | `147101******0001` | 6 digit awal (wilayah) + 6 bintang + 4 digit akhir |
| **Nomor KK (16 Digit)** | `1471010101080005` | `147101******0005` | 6 digit awal + 6 bintang + 4 digit akhir |
| **Nomor HP / WhatsApp**| `081234567890` | `0812****7890` | 4 digit awal + 4 bintang + 4 digit akhir |
| **Alamat Email** | `budi.santoso@gmail.com` | `b***o@gmail.com` | Karakter awal & akhir nama + domain |

---

## 4. Mekanisme Sanitasi Otomatis (Sanitizer Pipeline)

Sanitasi dilakukan secara rekursif pada seluruh array payload di `UserActivityLogger`:

```php
public static function sanitize(array $data): array
{
    foreach ($data as $key => $value) {
        $lowerKey = strtolower($key);

        // 1. Cek apakah key merupakan blacklisted
        foreach (self::BLACKLISTED_SENSITIVE_KEYS as $sensitive) {
            if (str_contains($lowerKey, $sensitive)) {
                $data[$key] = '******** [REDACTED SENSITIVE DATA]';
                continue 2;
            }
        }

        // 2. Cek apakah memuat NIK (16 digit angka)
        if (is_string($value) && preg_match('/^\d{16}$/', $value)) {
            $data[$key] = substr($value, 0, 6) . '******' . substr($value, -4);
        }

        // 3. Rekursif jika value berupa sub-array
        if (is_array($value)) {
            $data[$key] = self::sanitize($value);
        }
    }

    return $data;
}
```
