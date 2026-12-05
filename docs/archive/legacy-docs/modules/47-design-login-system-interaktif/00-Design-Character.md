# TECHNICAL DESIGN SPECIFICATION
## Advanced Modular SVG — 3D Cartoon Illustration System

### 1. CORE APPROACH

Gunakan pendekatan Modular Layered SVG dengan Advanced Shading, Gradient, Lighting, dan CSS Animation.

Jangan membuat ilustrasi flat vector sederhana.

Target visual harus menyerupai karakter 3D cartoon premium seperti gambar referensi.

Gunakan satu komposisi karakter utama yang terdiri dari banyak SVG groups dan subcomponents.

Setiap bagian memiliki layer visual tersendiri, tetapi seluruh bagian harus tetap menyatu sebagai satu karakter yang konsisten.

### 2. CHARACTER LAYER ARCHITECTURE

Struktur karakter:

`worker-character.svg`

Komposisi internal:

- Character shadow.
- Body base.
- Shirt and uniform.
- Neck.
- Head.
- Hair.
- Left eye.
- Right eye.
- Eyebrows.
- Eyelids.
- Nose.
- Mouth.
- Left arm.
- Right arm.
- Left hand.
- Right hand.
- Trousers.
- Left leg.
- Right leg.
- Shoes.

Gunakan SVG `<g>` dengan ID unik pada setiap bagian yang membutuhkan animasi.

Contoh ID:
- `character-head`
- `character-eyes`
- `character-eyelids`
- `character-left-arm`
- `character-right-arm`
- `character-mouth`
- `character-body`

Gunakan `viewBox` dan koordinat yang konsisten agar seluruh bagian tidak bergeser ketika dianimasikan.

### 3. ADVANCED 3D SHADING

Setiap objek harus memiliki kedalaman visual.

Gunakan kombinasi:

- Linear gradient untuk perubahan warna permukaan.
- Radial gradient untuk pencahayaan wajah.
- Soft shadow untuk kedalaman.
- Inner shadow jika sesuai.
- Specular highlights.
- Layered paths.
- Subtle ambient occlusion.
- Clipping paths.
- Masks.

Karakter harus memiliki:
- Volume wajah.
- Rambut dengan beberapa lapisan.
- Mata dengan highlight.
- Pakaian dengan lipatan.
- Sepatu dengan shading.
- Laptop dengan perspektif dan pantulan cahaya.

Hindari warna solid pada seluruh permukaan karakter.

### 4. INDEPENDENT ANIMATION SYSTEM

Buat animasi secara terpisah untuk setiap bagian.

| Bagian | Animasi |
|---|---|
| Head | Gentle tilt |
| Eyes | Natural blink |
| Eyelids | Open / close |
| Eyebrows | Expression changes |
| Mouth | Expression changes |
| Arms | Cover eyes / normal |
| Body | Idle breathing |
| Lamp | Glow intensity |
| Bulb | Light pulse |
| Water | Flow animation |
| Bubbles | Floating |

Animasi harus menggunakan transform-origin yang benar agar gerakan terlihat natural.

### 5. CHARACTER EXPRESSION ENGINE

Siapkan ekspresi yang dapat dipanggil berdasarkan state login:

- idle
- observing
- typing
- password_hidden
- password_visible
- loading
- error
- success

Gunakan state management client-side.

Pastikan perpindahan antar-ekspresi memiliki transisi yang halus dan tidak menyebabkan perubahan posisi karakter.

### 6. MODULAR ENVIRONMENT

Selain karakter, buat komponen SVG modular untuk:

- Hanging lamp.
- Idea bulb.
- Main pipeline.
- Pipeline connectors.
- Pipeline valve.
- Water treatment facility.
- Water flow.
- Water bubbles.
- Environmental plants.
- Background decoration.

Seluruh komponen harus menggunakan sistem koordinat yang terencana agar dapat disusun menjadi satu ilustrasi utuh.

### 7. LIGHTING SYSTEM

Buat satu sistem pencahayaan visual yang konsisten.

Lampu gantung menjadi sumber cahaya utama.

Gunakan:
- Warm light.
- Radial glow.
- Light beam.
- Soft shadows.
- Surface highlights.

Cahaya harus memengaruhi tampilan visual karakter dan objek di sekitarnya melalui gradient dan overlay yang telah dirancang.

Tidak perlu real-time rendering atau WebGL.

### 8. SVG INTEGRATION

Jangan sekadar menampilkan banyak file SVG sebagai gambar terpisah jika bagian tersebut harus dianimasikan bersama.

Gunakan pendekatan:
- Modular SVG source.
- SVG composition.
- Reusable SVG groups.
- CSS animation.
- Alpine.js state controller.

Jika diperlukan, gunakan satu SVG root untuk karakter dengan seluruh subkomponen di dalamnya, sementara aset lingkungan tetap modular.

Pastikan SVG dapat dikontrol dari Alpine.js tanpa konflik dengan DOM management Livewire.

### 9. PERFORMANCE

- Optimalkan SVG path.
- Hindari filter blur berlebihan.
- Gunakan CSS transform dan opacity.
- Hindari JavaScript animation loop.
- Batasi animasi simultan.
- Hormati prefers-reduced-motion.
- Hindari dependency animasi berat.

### 10. QUALITY REQUIREMENT

Karakter harus tetap terlihat menarik dan memiliki kualitas visual tinggi bahkan ketika:
- Mata tertutup.
- Mata terbuka.
- Tangan menutupi wajah.
- Kepala bergerak.
- Ekspresi berubah.
- Lampu menyala atau meredup.

Jangan mengorbankan kualitas ilustrasi demi kemudahan implementasi.

**Target: 3D cartoon appearance, modular SVG construction, smooth interactive animation, and consistent character anatomy.**