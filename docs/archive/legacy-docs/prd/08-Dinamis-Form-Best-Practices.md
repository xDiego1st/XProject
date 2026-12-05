# 08 — Dinamis Form Best Practices & Panduan Teknis

## 1. Pendahuluan
Dokumen ini merangkum *best practices* dan panduan teknis yang harus diikuti saat mengembangkan atau memodifikasi komponen `Dinamis Form` (`dinamis-form.blade.php` dan `dinamis-field.blade.php`). Hal ini bertujuan untuk mencegah terjadinya *bug* terkait *state management*, *DOM diffing*, dan reaktivitas pada Livewire v3 yang dikombinasikan dengan AlpineJS.

## 2. Reaktivitas Livewire V3
Pada Livewire V3, perlakuan terhadap `wire:model` mengalami perubahan signifikan:
- **Deferred by Default:** Penggunaan `wire:model` atau `wire:model.debounce` (tanpa `.live`) bersifat *deferred*. Livewire tidak akan mengirim AJAX *request* saat nilai berubah, melainkan hanya saat ada aksi (seperti submit atau klik tombol).
- **Gunakan `.live`:** Untuk *field* dinamis yang keberadaannya memengaruhi kemunculan *field* lain (contoh: kondisi umur menentukan munculnya riwayat kerja), **WAJIB** menggunakan `wire:model.live.debounce.500ms` atau `wire:model.live` (untuk radio/checkbox/select). Hal ini menjamin reaktivitas form secara langsung (*real-time*).

## 3. Penanganan Array Multi-Dimensi (Nested Array)
Ketika melakukan modifikasi pada data bersarang (contoh: menghapus properti spesifik dari `$this->formdata` menggunakan `Arr::forget`), Livewire seringkali tidak mendeteksi mutasi tersebut jika dilakukan secara langsung karena keterbatasan _tracking state_ pada array dalam.
- **Jangan gunakan:** `Arr::forget($this->formdata, 'path.ke.data');`
- **Gunakan (Re-assignment):** 
  ```php
  $data = $this->formdata;
  Arr::forget($data, 'path.ke.data');
  $this->formdata = $data; // Memicu update state Livewire
  ```

## 4. DOM Diffing (Morphdom) & AlpineJS
Bug di mana suatu form menghilang dan tidak bisa dimunculkan kembali (kecuali *refresh browser*) sering terjadi karena masalah *Morphdom*. Ketika sebuah komponen Blade dipanggil di dalam kondisi statis (`@if`) di dalam *looping* AlpineJS/Livewire:
- **Jangan abaikan `$attributes`:** Selalu sertakan `{{ $attributes }}` atau setidaknya teruskan atribut pembungkus (terutama `wire:key`) pada root div komponen Blade.
  ```blade
  <!-- SALAH: Atribut seperti wire:key akan hilang -->
  <div class="{{ $field->class }}"> ... </div>
  
  <!-- BENAR: wire:key diteruskan -->
  <div {{ $attributes->merge(['class' => $field->class]) }}> ... </div>
  ```
- **Pembungkus Permanen (Stable Wrapper):** Untuk menghilangkan form menggunakan `@continue` pada *looping*, hal ini bisa menyebabkan Livewire kehilangan pelacakan jika struktur DOM tidak identik. Sebaiknya bungkus komponen kondisional dengan `<div>` yang memiliki `wire:key` yang stabil:
  ```blade
  <div wire:key="wrapper-{{ $fullModelChild }}">
      @if($kondisi)
          <x-custom.forms.dinamis-field wire:key="field-{{ $fullModelChild }}" />
      @endif
  </div>
  ```

## 5. Konfigurasi Field Khusus (Contoh: Generate NIK)
- Untuk tombol *Generate* pada field tertentu (seperti NIK dan KK), pastikan blok _UI render_ di komponen `dinamis-field.blade.php` mengakomodasi `type === 'text'`. NIK dan KK sering diset sebagai `text` (bukan `number`) agar nilai berawalan angka `0` tidak hilang. Blok `text` harus mendukung `generate_button` jika disediakan oleh konfigurasi halaman.

## 6. Standardisasi Reaktivitas Dinamis Form & Larangan Hardcoding pada Komponen UI
- **Pemisahan Peran Komponen UI (Separation of Concerns):** Komponen UI generik (seperti `public-select2.blade.php`, `select2.blade.php`, atau custom input lainnya) **DILARANG KERAS** memuat daftar nama field bisnis secara statis/hardcoded (seperti `['alamat_kelurahan', 'status_kepemilikan', ...]`).
- **Reaktivitas Berbasis Skema & Metadata (Schema-Driven Reactivity):** Reaktivitas (apakah field harus memicu re-render server via `wire:model.live` atau `$wire.set(..., true)`) harus ditentukan secara deklaratif pada Seeder (`FormSeeder` / `LlttFormSeeder`) menggunakan:
  1. `'is_reactive' => true` atau `'layout_config' => ['is_reactive' => true]`.
  2. Aturan kondisional `custom_conditions` (di mana field menjadi `target_field` bagi field lain).
  3. Relasi `depends_on`.
- **Propagasi Melalui Komponen Orkestrasi (`dinamis-field`):** Komponen `dinamis-field.blade.php` bertindak sebagai orkestrator yang mengevaluasi apakah field tersebut reaktif (melalui properti skema atau method `isReactiveField()` pada Livewire component / trait `WithFormDinamis`), kemudian meneruskan props `:isLive="$isFieldReactive"` dan `:isReactive="$isFieldReactive"` ke komponen UI di bawahnya.

