# SOP & Workflow UI Configuration

## 1. Universal Workflow Engine (`WorkflowService`)
Arsitektur workflow SIDAK tidak lagi mengandalkan angka status statis yang di-hardcode dalam kode. Seluruh alur status, tindakan, dan hak otorisasi dikonfigurasi melalui dua tabel universal:
1. `form_statuses`: Master tahapan status per form (contoh: Diajukan, Verifikasi Kelurahan, Selesai).
2. `form_status_transitions`: Aturan perpindahan status, aksi yang tersedia, role yang berwenang, dan syarat catatan penolakan.

---

## 2. Dynamic Workflow State & History Separation
- `form_answer_workflow_states`: Menampung kondisi terkini suatu berkas (Current Status ID, Status Code numerik untuk mobile, Flag Penolakan, Catatan Penolakan, dan Aktor Terakhir).
- `form_answer_workflow_histories`: Menampung riwayat audit tindakan yang immutable (tidak pernah diubah atau dihapus, mencatat aktor, waktu, pesan aksi, IP, dan User Agent).

---

## 3. Role-Based Scoping & Actions
- **SURVEYOR**: Mengisi formulir, mengunggah dokumentasi dan koordinat GPS lapangan. Status awal: `diajukan` (code 1).
- **ADMIN-KELURAHAN**: Memverifikasi berkas yang berada dalam cakupan wilayah kelurahannya (`scope_check`). Dapat melakukan `verifikasi_kelurahan` (code 2) atau `tolak_kelurahan` dengan catatan alasan penolakan.
- **ADMIN-KECAMATAN**: Memverifikasi berkas tingkat kecamatan. Dapat melakukan `setujui_kecamatan` (code 3 / selesai) atau `tolak_kecamatan`.
- **SUPER-ADMIN**: Memiliki otoritas bypass penuh di seluruh tahapan dan wilayah. Dapat mengonfigurasi SOP workflow form via UI `ServiceStatusManager`.
