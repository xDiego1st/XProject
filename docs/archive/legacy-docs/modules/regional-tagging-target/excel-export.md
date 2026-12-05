# Excel & PDF Export Parity Standards

Dokumen ini mendokumentasikan standarisasi dan keselarasan (*parity*) antara tampilan web, ekspor Excel harian, ekspor multi-sheet range, dan ekspor bulanan.

---

## 1. Single Source of Truth

> **Aturan Mutlak**: Angka target pada Rekap Harian Web View, Export Excel Rekap Harian (`RekapHarianExport`), Export Excel Multi-Sheet (`RekapHarianMultiSheetExport`), dan Export Excel Bulanan (`RekapBulananExport`) WAJIB IDENTIK dan bersumber dari service layer yang sama: `App\Services\Wilayah\RegionalTargetService`.

Tidak ada lagi formula hardcoded `$target = 10` atau `$this->target = $totalDays * 10`.

---

## 2. Implementasi pada Export Classes

### A. `RekapHarianExport.php` (Single Date Export)
Setiap baris petugas di-map secara dinamis:
```php
$targetInfo = app(RegionalTargetService::class)->getTargetInfoForUser($user, $this->date);
$target = $targetInfo['target'];
$ketTarget = $targetInfo['label'];

// Styling kondisional: latar belakang merah muda jika Tagging < Target RW
$targetVal = (int) $sheet->getCell("G{$row}")->getValue();
$taggingValue = (int) $sheet->getCell("I{$row}")->getValue();
if ($targetVal > 0 && $taggingValue < $targetVal) {
    $sheet->getStyle("I{$row}")->applyFromArray([
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'color' => ['argb' => 'FFFFCCCC'], // Latar merah muda lembut
        ],
    ]);
}
```

Kolom Excel yang dihasilkan:
- **Kolom G (Min.Target)**: Angka target harian RW (misal `15`, `25`).
- **Kolom H (Ket.Target)**: Penjelasan target (misal `Target RW 008 (15 tagging/hari)` atau `Belum dikonfigurasi`).
- **Kolom I (Tagging)**: Realisasi jumlah survey.
- **Kolom L (Keterangan)**: Status ketercapaian target:
  - `Tercapai (Surplus X)` jika realisasi > target.
  - `Tercapai (Tepat Target)` jika realisasi = target.
  - `Belum Tercapai (Kurang X)` jika realisasi < target.
  - `Libur/Non-Hari Kerja` jika bukan hari kerja.

---

### B. `RekapHarianMultiSheetExport.php` (Range Multi-Sheet Export)
Setiap sheet harian dan sheet ringkasan rentang menghitung akumulasi target:
```php
$targetPeriod = app(RegionalTargetService::class)->getTargetForUserPeriod(
    $user, 
    $this->startDate, 
    $this->endDate
);
$targetUser = $targetPeriod['target'];
$ketTarget = $targetPeriod['label']; // misal: Target RW 002 (15 tagging/hari × 5 hari kerja)
```

Target periode memperhitungkan:
1. Jumlah hari kerja efektif via `WorkingCalendarService::countWorkingDays`.
2. Libur akhir pekan (Sabtu & Minggu).
3. Hari libur nasional yang terdaftar.

---

### C. `RekapBulananExport.php` (Monthly Export)
Sama dengan multi-sheet export, target bulanan dihitung dari akumulasi hari kerja dalam bulan tersebut dikalikan target masing-masing RW petugas.

---

## 3. Komparasi Formula: Lama vs Baru

| Komponen | Implementasi Lama (Hardcoded) | Implementasi Baru (Dinamis Berbasis RW) |
|---|---|---|
| **Target Harian Petugas** | Statis `10` untuk semua | Mengikuti RW penugasan (`RegionalTargetService::getTargetInfoForUser`) |
| **Keterangan Target** | `Min. Target 10 / hari` | `Target RW 008 (15 tagging/hari)` dinamis |
| **Pewarnaan Sel Tagging** | Merah jika `< 10` | Merah jika `< target RW masing-masing` |
| **Target Rentang Tanggal** | `Jumlah Hari × 10` | `Σ (Target RW × Hari Kerja Efektif)` |
| **Hari Libur / Weekend** | Dihitung tetap target 10 | Target 0, keterangan `Libur/Non-Hari Kerja` |
| **RW Belum Diatur** | Diasumsikan 10 | Ditandai `Belum Dikonfigurasi` |
