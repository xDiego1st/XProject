# STRICT DESIGN REPLICATION & SVG GENERATION PROMPT
# IPAL AUTHENTICATION PAGE — REFERENCE-ACCURATE REDESIGN

## 1. PRIMARY OBJECTIVE

Lakukan redesign halaman login aplikasi layanan IPAL dengan mengikuti gambar referensi yang saya lampirkan.

**Gambar referensi merupakan MASTER DESIGN. Bukan sekadar inspirasi.**

Saya ingin hasil implementasi memiliki komposisi visual, proporsi, layout, penempatan objek, ukuran panel, spacing, hierarchy, dan karakter ilustrasi yang semirip mungkin dengan gambar referensi.

Jangan membuat interpretasi desain sendiri.
Jangan mengubah komposisi utama.
Jangan menyederhanakan ilustrasi.
Jangan mengganti karakter manusia dengan robot, maskot tetesan air, atau ilustrasi abstrak.
Jangan mengganti split-screen dengan layout lain.

Yang boleh disesuaikan adalah identitas visual agar mencerminkan layanan IPAL, sanitasi, pengolahan air limbah, dan infrastruktur perpipaan.

### Prinsip utama:

- 100% mengikuti struktur dan komposisi referensi.
- Mengadaptasi warna menjadi tema IPAL.
- Mengadaptasi ilustrasi menjadi petugas layanan IPAL dan instalasi perpipaan.
- Seluruh elemen ilustrasi dibuat secara khusus.
- Setiap elemen visual SVG dibuat terpisah.
- Setiap elemen interaktif harus benar-benar dapat dianimasikan.
- Tidak menggunakan satu gambar statis untuk seluruh banner.

Target akhir adalah reproduksi desain yang sangat dekat dengan referensi, tetapi memiliki identitas visual IPAL.

---

# 2. REFERENCE LAYOUT — DO NOT CHANGE THE COMPOSITION

Pertahankan struktur utama gambar referensi.

Gunakan layout dua kolom dengan komposisi berikut:

## A. Overall Container

- Full viewport authentication experience.
- Background luar berwarna soft neutral.
- Main container berada di tengah layar.
- Container memiliki rounded corners yang elegan.
- Panel kiri dan kanan memiliki tinggi yang sama.
- Kedua panel menyatu dalam satu container.
- Tidak menggunakan card tambahan yang tidak ada pada referensi.

## B. Left Panel — Login Form

Panel kiri menggunakan background putih.

Proporsi:
- Sekitar 50% lebar container.
- Form berada tepat di tengah secara vertikal.
- Form memiliki max-width sekitar 480–520px.
- Logo berada di atas heading.
- Jarak antar elemen mengikuti referensi.

Susunan wajib:

1. Logo aplikasi.
2. Nama layanan IPAL.
3. Heading "Selamat Datang!"
4. Deskripsi singkat.
5. Input username/email.
6. Input password.
7. Remember me.
8. Forgot password jika tersedia.
9. Tombol Login.
10. Footer informasi.

Jangan mengubah urutan elemen tersebut.

## C. Right Panel — Illustration Banner

Panel kanan menggunakan background gradient biru muda, aqua, dan teal.

Proporsi:
- Sekitar 50% lebar container.
- Ilustrasi mengisi hampir seluruh panel.
- Karakter menjadi focal point.
- Headline berada di area bawah kiri ilustrasi.
- Lampu gantung berada di bagian atas.
- Lampu ide berada di dekat karakter.
- Instalasi pipa berada di area bawah dan belakang karakter.

Pertahankan komposisi visual gambar referensi.

---

# 3. STRICT SVG GENERATION REQUIREMENT

INI ADALAH KETENTUAN PALING PENTING.

Saya ingin setiap objek visual pada banner dibuat menggunakan SVG yang di-generate secara khusus oleh AI coding agent.

Jangan menggunakan:
- PNG sebagai ilustrasi utama.
- JPG sebagai ilustrasi utama.
- GIF.
- Ilustrasi stok.
- URL gambar eksternal.
- Icon library sebagai pengganti ilustrasi utama.
- Satu SVG raksasa yang tidak memiliki struktur bagian.
- Screenshot gambar referensi sebagai background.

Buat setiap ilustrasi sebagai file SVG terpisah.

### SVG assets yang wajib dibuat:

| No | SVG Asset | Fungsi |
|---|---|---|
| 1 | `worker-character.svg` | Karakter petugas IPAL |
| 2 | `worker-head.svg` | Kepala dan wajah karakter |
| 3 | `worker-eyes.svg` | Mata dan kelopak mata |
| 4 | `worker-arms.svg` | Tangan dan lengan |
| 5 | `worker-body.svg` | Tubuh dan seragam |
| 6 | `worker-laptop.svg` | Laptop karakter |
| 7 | `hanging-lamp.svg` | Lampu gantung |
| 8 | `idea-bulb.svg` | Lampu ide bercahaya |
| 9 | `pipeline-main.svg` | Pipa utama |
| 10 | `pipeline-valve.svg` | Katup dan sambungan pipa |
| 11 | `water-flow.svg` | Aliran air |
| 12 | `treatment-plant.svg` | Instalasi pengolahan air |
| 13 | `water-bubbles.svg` | Gelembung air |
| 14 | `environment.svg` | Tanaman dan lingkungan |
| 15 | `banner-background.svg` | Dekorasi latar banner |
| 16 | `water-wave.svg` | Gelombang air |

Nama file boleh disesuaikan dengan struktur proyek, tetapi setiap elemen harus tetap modular.

### SVG Quality Requirements

Setiap SVG harus dibuat dengan:
- SVG paths.
- Linear gradients.
- Radial gradients.
- Layering.
- Drop shadows.
- Highlights.
- Soft shadows.
- Clipping paths jika diperlukan.
- Masking jika diperlukan.
- Proper viewBox.
- Responsive scaling.

Untuk karakter manusia:
- Gunakan bentuk 3D cartoon.
- Buat kedalaman visual melalui shading.
- Gunakan gradient pada wajah, rambut, pakaian, dan sepatu.
- Tambahkan highlight pada bagian yang terkena cahaya.
- Gunakan shadow untuk memberikan volume.
- Proporsi anatomi harus natural.
- Hindari tampilan flat vector.

**PENTING:** Jangan memecah karakter menjadi SVG terpisah yang kemudian kehilangan kesatuan visual. File SVG boleh modular, tetapi harus disusun menjadi satu karakter utuh melalui komposisi komponen.

Semua SVG harus merupakan hasil kreasi baru untuk proyek ini, bukan hasil download dari internet.

---

# 4. MAIN CHARACTER — FOLLOW THE REFERENCE

Karakter manusia harus mengikuti konsep visual gambar referensi:

- Pria muda bergaya 3D cartoon.
- Rambut cokelat tertata.
- Wajah ramah.
- Ekspresi profesional.
- Menggunakan seragam petugas layanan IPAL.
- Seragam berwarna biru navy dengan aksen teal.
- Terdapat emblem kecil bertema air pada seragam.
- Menggunakan celana kerja berwarna navy.
- Menggunakan sepatu kerja atau sneakers putih.
- Duduk santai di atas pipa utama.
- Memegang laptop di pangkuannya.

Pertahankan:
- Posisi duduk.
- Arah tubuh.
- Sudut kepala.
- Posisi kaki.
- Posisi tangan.
- Perspektif laptop.
- Proporsi karakter terhadap banner.

Jangan membuat karakter berdiri.
Jangan membuat karakter memegang alat yang mengubah pose referensi.
Jangan mengganti karakter menjadi maskot.

Karakter harus menjadi pusat perhatian seperti pada gambar referensi.

---

# 5. HANGING LAMP & IDEA BULB

## A. Hanging Lamp

Buat lampu gantung seperti referensi:
- Berada di area atas banner.
- Menggantung menggunakan kabel vertikal.
- Memiliki kap lampu berbentuk dome.
- Warna deep teal atau navy.
- Cahaya warm white.
- Memiliki light beam transparan ke bawah.
- Memiliki soft radial glow.

Animasi:
- Cahaya berkedip sangat halus.
- Intensitas glow dapat berubah berdasarkan interaksi.
- Jangan membuat lampu berkedip terlalu cepat.

## B. Idea Bulb

Buat lampu ide di dekat kepala karakter.

Lampu harus terlihat jelas:
- Bentuk bohlam.
- Warna kuning keemasan.
- Radial glow.
- Highlight.
- Elemen garis cahaya kecil di sekelilingnya.

Interaksi:
- Idle: cahaya menyala lembut.
- Username focus: glow sedikit meningkat.
- Password focus: cahaya stabil.
- Password reveal: glow meningkat.
- Login loading: pulsing.
- Login failed: cahaya meredup sementara.
- Login success: cahaya menyala lebih terang.

Semua efek dibuat menggunakan SVG dan CSS.

---

# 6. IPAL PIPELINE ENVIRONMENT

Ganti elemen dekoratif generik pada referensi dengan instalasi perpipaan IPAL.

Namun pertahankan komposisi, perspektif, dan kedalaman visual referensi.

Buat:
- Pipa utama berdiameter besar.
- Pipa dengan elbow.
- Sambungan pipa.
- Valve.
- Bak pengolahan air limbah.
- Saluran air.
- Instalasi pengolahan.
- Tanaman hijau.
- Air yang mengalir keluar dari pipa.

Pipa utama menjadi tempat karakter duduk.

Buat pipa memiliki:
- Cylindrical shading.
- Gradient highlights.
- Soft shadows.
- Perspective.
- Depth.
- Surface details.

Air:
- Berwarna aqua dan ocean blue.
- Memiliki efek transparansi.
- Memiliki gelombang.
- Memiliki animasi aliran.
- Memiliki highlight.

Jangan menggunakan bentuk pipa flat tanpa volume.

---

# 7. REAL INTERACTIVE CHARACTER ANIMATION

Karakter harus memiliki state yang dapat berubah berdasarkan aktivitas login.

Semua state dikelola melalui frontend.

### State 1: IDLE

- Mata berkedip secara natural.
- Kepala bergerak sedikit.
- Tubuh melakukan breathing animation.
- Rambut dan pakaian tetap stabil.
- Lampu ide menyala lembut.

### State 2: USERNAME FOCUS

- Kepala sedikit mengarah ke form.
- Mata melihat ke arah pengguna.
- Ekspresi ramah.

### State 3: PASSWORD FOCUS

- Mata mulai tertutup.
- Kepala sedikit berpaling.
- Tangan bergerak untuk menutupi mata.

### State 4: PASSWORD HIDDEN

- Mata tertutup.
- Kedua tangan atau salah satu tangan menutupi mata.
- Gerakan berlangsung smooth.

### State 5: PASSWORD REVEAL

- Mata terbuka kembali.
- Tangan kembali ke posisi normal.
- Karakter memperhatikan pengguna.

### State 6: LOADING

- Karakter menunjukkan ekspresi fokus.
- Laptop menampilkan indikator aktivitas.
- Lampu ide melakukan pulsing.

### State 7: LOGIN FAILED

- Kepala sedikit miring.
- Ekspresi bingung.
- Mata menunjukkan ekspresi kecewa.
- Lampu ide meredup sesaat.

### State 8: LOGIN SUCCESS

- Karakter tersenyum.
- Mengangkat tangan atau memberikan gestur positif.
- Lampu ide menyala lebih terang.

Gunakan transisi CSS yang natural.

Jangan menggunakan satu animasi yang sama untuk seluruh state.

---

# 8. BANNER TEXT AND CAROUSEL

Pertahankan posisi teks seperti referensi.

Buat tiga slide:

Slide 1:
"Pelayanan IPAL Lebih Mudah"

"Kelola layanan pengolahan air limbah melalui satu platform pelayanan digital."

Slide 2:
"Sanitasi Lingkungan Lebih Baik"

"Mendukung lingkungan yang bersih, sehat, dan berkelanjutan."

Slide 3:
"Solusi Perpipaan Terintegrasi"

"Informasi dan layanan infrastruktur perpipaan dalam satu sistem."

Carousel:
- Three navigation dots.
- Smooth transition.
- Auto slide.
- Manual navigation.
- Pause saat hover.
- Tidak mengganggu karakter.

Pertahankan posisi headline di bagian bawah kiri banner.

---

# 9. BANNER COLLAPSE / EXPAND

Tambahkan tombol circular toggle di perbatasan panel kiri dan kanan.

Posisi dan tampilannya mengikuti referensi.

Ketika banner ditutup:
- Banner menghilang dengan animasi.
- Login form berpindah ke tengah.
- Form tetap memiliki max-width.
- Background memenuhi viewport.
- Tidak terjadi reload.

Ketika dibuka:
- Banner kembali muncul.
- Karakter dan ilustrasi kembali pada posisi awal.
- Layout kembali seperti semula.

Gunakan Alpine.js dan CSS transition.

Simpan preferensi tampilan dengan localStorage jika memungkinkan.

---

# 10. LOGIN FORM

Pertahankan susunan dan proporsi seperti gambar referensi.

Gunakan:
- Logo.
- Heading.
- Description.
- Username/email.
- Password.
- Password reveal.
- Remember me jika tersedia.
- Forgot password jika tersedia.
- Login button.
- Footer.

Gunakan warna:
- Deep teal.
- Aqua.
- Navy.
- White.

Pastikan form tetap sederhana sehingga ilustrasi banner menjadi elemen visual utama.

Jangan mengubah sistem autentikasi backend.

---

# 11. ANIMATED BACKGROUND

Buat elemen animasi menggunakan CSS dan SVG:
- Floating bubbles.
- Flowing water.
- Soft gradient.
- Ambient glow.
- Subtle wave.

Animasi harus ringan dan tidak menyebabkan layout reflow.

Hormati prefers-reduced-motion.

---

# 12. PROJECT ARCHITECTURE

Lakukan audit terlebih dahulu untuk mengetahui struktur proyek.

Jika menggunakan Laravel + Livewire + Alpine.js:

- Laravel/Livewire: autentikasi dan validasi.
- Alpine.js: interaksi frontend.
- CSS: animasi.
- SVG: seluruh ilustrasi modular.

Contoh struktur:

resources/
  views/
    auth/
      login.blade.php
  js/
    components/
      login-interaction.js
  css/
    components/
      login.css
  images/
    login/
      svg/
        worker-character.svg
        worker-head.svg
        worker-eyes.svg
        worker-arms.svg
        worker-body.svg
        worker-laptop.svg
        hanging-lamp.svg
        idea-bulb.svg
        pipeline-main.svg
        pipeline-valve.svg
        water-flow.svg
        treatment-plant.svg
        water-bubbles.svg
        environment.svg
        banner-background.svg
        water-wave.svg

Sesuaikan lokasi file dengan struktur aktual proyek.

Jangan membuat struktur folder baru secara membabi buta.

---

# 13. STRICT IMPLEMENTATION RULES

1. Jangan mengubah backend authentication.
2. Jangan mengubah route login.
3. Jangan mengubah database.
4. Jangan mengganti layout utama dari referensi.
5. Jangan mengganti karakter manusia menjadi robot atau maskot.
6. Jangan menggunakan gambar stok.
7. Jangan menggunakan satu PNG sebagai seluruh banner.
8. Jangan menggunakan emoji sebagai pengganti ilustrasi.
9. Jangan menggunakan icon library untuk menggantikan objek ilustrasi utama.
10. Jangan menambahkan dependency animasi berat.
11. Jangan menggunakan Livewire untuk interaksi client-side.
12. Jangan menghilangkan elemen visual utama dari referensi.
13. Jangan mengimplementasikan SVG dengan bentuk sederhana yang terlihat seperti hasil placeholder.
14. Jangan mengklaim interaksi bekerja jika SVG sebenarnya tidak memiliki bagian yang dapat dianimasikan.

---

# 14. REQUIRED IMPLEMENTATION WORKFLOW

### Phase 1 — Audit
Audit halaman login aktif dan teknologi proyek.

### Phase 2 — SVG Asset Generation
Generate seluruh SVG secara individual.

Pastikan setiap SVG:
- Memiliki viewBox.
- Memiliki ukuran yang konsisten.
- Memiliki visual berkualitas.
- Dapat diintegrasikan dengan SVG lainnya.
- Dapat dianimasikan jika diperlukan.

### Phase 3 — SVG Composition
Gabungkan seluruh asset menjadi satu komposisi banner.

Atur:
- Z-index.
- Position.
- Scale.
- Perspective.
- Lighting.
- Shadows.
- Alignment.

### Phase 4 — Layout Implementation
Implementasikan split-screen sesuai referensi.

### Phase 5 — Interaction
Hubungkan seluruh state karakter, lampu, dan form.

### Phase 6 — Optimization
Optimalkan SVG, CSS, responsive layout, dan performa.

### Phase 7 — Testing
Uji semua state dan seluruh ukuran layar.

---

# 15. VISUAL QUALITY CONTROL

Setelah implementasi, ambil screenshot pada resolusi yang sama dengan gambar referensi, yaitu 1536 × 1024, jika memungkinkan.

Bandingkan hasil implementasi dengan referensi.

Periksa:
- Proporsi kedua panel.
- Posisi logo.
- Posisi form.
- Ukuran input.
- Ukuran tombol.
- Posisi lampu.
- Posisi karakter.
- Ukuran karakter.
- Posisi pipa.
- Posisi headline.
- Warna background.
- Spacing.
- Rounded corners.

Lakukan iterasi perbaikan sampai komposisinya sangat mendekati referensi.

Jangan hanya menyelesaikan implementasi setelah halaman berhasil dirender.

---

# 16. FINAL ACCEPTANCE CRITERIA

- [ ] Komposisi layout sangat mendekati gambar referensi.
- [ ] Panel kiri putih dan panel kanan ilustratif.
- [ ] Seluruh proporsi mengikuti referensi.
- [ ] Karakter manusia 3D cartoon.
- [ ] Karakter menggunakan seragam petugas IPAL.
- [ ] Karakter duduk di atas pipa sambil menggunakan laptop.
- [ ] Lampu gantung dibuat dengan SVG sendiri.
- [ ] Lampu ide dibuat dengan SVG sendiri.
- [ ] Pipa dan instalasi dibuat dengan SVG sendiri.
- [ ] Water flow dibuat dengan SVG sendiri.
- [ ] Bubble dibuat dengan SVG sendiri.
- [ ] Background ilustrasi dibuat dengan SVG sendiri.
- [ ] Setiap bagian SVG dapat dianimasikan sesuai fungsinya.
- [ ] Karakter bereaksi terhadap input.
- [ ] Karakter bereaksi terhadap reveal password.
- [ ] Karakter bereaksi terhadap login error.
- [ ] Lampu memiliki state interaktif.
- [ ] Banner dapat collapse dan expand.
- [ ] Login form berpindah ke tengah.
- [ ] Responsive.
- [ ] Tidak ada error.
- [ ] Backend autentikasi tidak berubah.

---

## FINAL DIRECTIVE

Saya ingin hasil implementasi yang secara visual sangat mendekati gambar referensi yang diberikan.

Jangan berkreasi ulang terhadap layout utama. Jangan mengubah posisi elemen utama. Jangan menyederhanakan desain.

Tugas kamu adalah mereproduksi komposisi desain tersebut, kemudian mengganti identitas ilustrasinya menjadi layanan IPAL dan perpipaan.

**SELURUH OBJEK ILUSTRASI WAJIB DI-GENERATE SECARA KHUSUS DALAM BENTUK SVG MODULAR.**

Jangan mengambil SVG siap pakai dari internet.

Jangan mengganti ilustrasi dengan gambar generik.

Jangan menggunakan satu gambar statis untuk seluruh banner.

Setiap SVG harus memiliki kualitas visual yang baik dan dapat disusun menjadi satu ilustrasi utuh.

Prioritaskan kemiripan visual terhadap referensi, kualitas ilustrasi karakter, detail instalasi perpipaan, pencahayaan, dan interaktivitas.

Hasil akhir harus terlihat seperti desain referensi yang sama, tetapi memang dibuat khusus untuk aplikasi layanan IPAL.