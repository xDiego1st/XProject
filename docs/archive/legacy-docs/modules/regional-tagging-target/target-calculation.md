# Target Calculation Algorithms & Formulas

Dokumen ini mendokumentasikan formula matematika, algoritma kalkulasi target harian, target akumulatif periode, sisa target, dan persentase pencapaian.

---

## 1. Rumus Dasar Target Tagging

### A. Target Harian Petugas ($T_{\text{harian}}$)

Untuk seorang petugas $u$ pada tanggal pendataan $d$:

$$T_{\text{harian}}(u, d) = \begin{cases} 
0, & \text{jika } \text{isWorkingDay}(d) = \text{false} \\
T_{\text{indiv}}(u, d), & \text{jika penugasan individual aktif} \\
T_{\text{rw}}(\text{rw}_u, d), & \text{jika master RW terdaftar \& dikonfigurasi} \\
0, & \text{jika belum dikonfigurasi}
\end{cases}$$

Di mana:
- $T_{\text{rw}}(\text{rw}_u, d)$ adalah target RW yang berlaku pada tanggal $d$ (mengambil snapshot histori `regional_rw_target_histories` di mana $\text{effective\_date} \le d \le \text{end\_date}$).
- $T_{\text{indiv}}(u, d)$ adalah nilai override target pada `regional_rw_assignments`.

---

### B. Target Akumulatif Periode ($T_{\text{periode}}$)

Untuk rentang tanggal antara $d_{\text{start}}$ dan $d_{\text{end}}$ (misal pada Rekap Multi-Sheet / Bulanan):

$$T_{\text{periode}}(u) = \sum_{d = d_{\text{start}}}^{d_{\text{end}}} T_{\text{harian}}(u, d)$$

Jika target RW konstan ($T_{\text{rw}}$) sepanjang periode dan jumlah hari kerja efektif adalah $N_{\text{kerja}}$:

$$T_{\text{periode}}(u) = T_{\text{rw}} \times N_{\text{kerja}}$$

> **PENTING**: Target akumulatif TIDAK MENGGUNAKAN rumus lama $N_{\text{hari}} \times 10$. Seluruh perhitungan bersumber dari `WorkingCalendarService::countWorkingDays` dikalikan target RW masing-masing petugas.

---

## 2. Rumus Realisasi, Sisa Target, dan Pencapaian (%)

### A. Realisasi Tagging ($R$)
Jumlah formulir survey yang berhasil diselesaikan pada tanggal terkait:

$$R = \text{COUNT}(\text{form\_answers.id})$$

---

### B. Sisa Target ($S$)

$$S = \max(0, T - R)$$

- Jika $R \ge T$, maka $S = 0$ (tidak bernilai negatif).
- Jika $R < T$, maka $S = T - R$.

---

### C. Persentase Pencapaian Target ($P$)

$$P = \begin{cases} 
100.0\%, & \text{jika } T = 0 \text{ dan } R > 0 \\
0.0\%, & \text{jika } T = 0 \text{ dan } R = 0 \\
\text{round}\left(\frac{R}{T} \times 100, 1\right), & \text{jika } T > 0
\end{cases}$$

Pencapaian dapat melebihi $100\%$ jika surveyor menyelesaikan lebih dari target yang ditentukan (misal $150\%$), yang ditandai dengan badge hijau surplus.

---

### D. Penentuan Status Pencapaian

$$\text{Status} = \begin{cases}
\textbf{Libur/Non-Hari Kerja}, & \text{jika } \text{isWorkingDay}(d) = \text{false} \\
\textbf{Tercapai}, & \text{jika } R \ge T \text{ dan } T > 0 \\
\textbf{Tercapai}, & \text{jika } T = 0 \text{ dan } R > 0 \\
\textbf{Belum Diatur}, & \text{jika } T = 0 \text{ dan } R = 0 \\
\textbf{Belum Tercapai}, & \text{jika } R < T
\end{cases}$$
