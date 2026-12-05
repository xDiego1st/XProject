# Effective Dating & Target History Snapshot

Dokumen ini menjelaskan mekanisme *Effective Dating* dan snapshot historis yang menjamin integritas data masa lalu (*historical data immutability*).

---

## 1. Masalah yang Diselesaikan

Apabila target harian RW 001 diubah dari 10 menjadi 25 pada tanggal 1 Juni 2026:
- Laporan Rekap Harian untuk bulan **Januari 2026** TIDAK BOLEH berubah menjadi 25.
- Jika laporan bulan Januari ikut berubah, maka evaluasi kinerja masa lalu akan salah dan petugas yang tadinya tercapai akan tercatat seolah-olah tidak mencapai target.

Oleh karena itu, sistem menerapkan mekanisme **Effective Dating Timeline**.

---

## 2. Struktur Data Timeline

Setiap baris di tabel `regional_rw_target_histories` merepresentasikan periode waktu aktif dari suatu nilai target:

$$\text{Masa Berlaku} = [\text{effective\_date}, \text{end\_date}]$$

- `effective_date`: Tanggal awal target baru mulai berlaku.
- `end_date`: Tanggal akhir berlakunya target tersebut. Jika `NULL`, berarti target ini sedang aktif dan berlaku hingga waktu yang belum ditentukan.

### Contoh Timeline Perubahan Target:

| ID Histori | Target | Effective Date | End Date | Keterangan |
|:---:|:---:|:---:|:---:|---|
| 1 | `10` | `2026-01-01` | `2026-05-31` | Target awal semester 1 |
| 2 | `25` | `2026-06-01` | `NULL` | Penyesuaian target semester 2 |

---

## 3. Algoritma Query Pada Tanggal Tertentu ($d$)

Untuk mencari target RW pada tanggal sembarang $d$:

```sql
SELECT target_baru 
FROM regional_rw_target_histories 
WHERE regional_rw_id = :rw_id 
  AND effective_date <= :d 
  AND (end_date IS NULL OR end_date >= :d)
ORDER BY effective_date DESC 
LIMIT 1;
```

- Jika $d = \text{'2026-03-15'}$, kondisi `effective_date <= '2026-03-15' AND end_date >= '2026-03-15'` mencocokkan record ID 1 $\to$ Mengembalikan **10**.
- Jika $d = \text{'2026-07-20'}$, kondisi `effective_date <= '2026-07-20' AND end_date IS NULL` mencocokkan record ID 2 $\to$ Mengembalikan **25**.

Dengan mekanisme ini, laporan masa lalu dijamin **100% kekal dan tidak terdistorsi**.

---

## 4. Prosedur Transaksional Update Target (`updateTarget`)

Ketika pengelola wilayah memperbarui target melalui `RegionalTargetService::updateTarget`:

1. **DB Transaction**: Dibungkus dalam database transaction untuk mencegah inkonsistensi data jika terjadi kegagalan.
2. **Penutupan Periode Lama**: Jika ada histori aktif yang `end_date`-nya `NULL` dan `effective_date < new_effective_date`, maka `end_date` record lama otomatis diatur menjadi:
   $$\text{end\_date}_{\text{lama}} = \text{new\_effective\_date} - 1\text{ hari}$$
3. **Penyimpanan Record Histori Baru**:
   - `target_sebelumnya`: Diambil dari nilai target lama.
   - `target_baru`: Nilai target baru.
   - `effective_date`: Tanggal berlakunya target baru.
   - `end_date`: `NULL`.
   - `actor_id` & `actor_role`: Kredensial pengelola yang melakukan perubahan.
   - `alasan_perubahan`: Catatan/justifikasi resmi.
   - `metadata`: Snapshot JSON berisi detail wilayah dan timestamp.
4. **Pembaruan Nilai Aktif Master RW**: Kolom `regional_rws.target_harian` diperbarui ke nilai terbaru untuk performa query cepat.
5. **Audit Trail Logging**: Tercatat secara otomatis ke audit trail sistem (`UserActivityLogger`).
