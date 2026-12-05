# THEME ENGINE & PERSISTENCE ARCHITECTURE
## Panduan Teknis Sistem Dua Tema: Blue SuperApp & Emerald Green

---

## 1. ATURAN HUKUM TEMA

Sesuai instruksi mutlak Master Prompt:
1. **Fitur pergantian tema yang sudah tersedia WAJIB DIPERTAHANKAN.**
2. **Tidak boleh menghapus tema manapun:**
   - Theme A: **Blue Super App**
   - Theme B: **Emerald Green**
3. **Mekanisme pergantian tema tetap berjalan secara langsung (instan) tanpa reload halaman.**
4. **Preferensi tema tersimpan secara persisten menggunakan `localStorage` (`public_theme`).**
5. **Kualitas visual kedua tema harus setara, simetris, dan premium.**
6. **Seluruh komponen, border, hover, active state, dan visual depth mengikuti tema yang aktif.**

---

## 2. MEKANISME TEKNIS RUNTIME

### A. Anti-FOUC (Flash of Unstyled Content) di `<head>`
Sebelum DOM selesai di-render oleh browser, skrip blocking ringan membaca `localStorage` dan langsung menyetel atribut `data-public-theme` pada tag `<html>`:

```html
<script @nonce>
    (function() {
        var savedTheme = localStorage.getItem('public_theme') || 'blue';
        document.documentElement.setAttribute('data-public-theme', savedTheme);
    })();
</script>
```

### B. Live Theme Switching Handler
```javascript
window.setPublicTheme = function(theme) {
    if (theme !== 'blue' && theme !== 'green') theme = 'blue';
    try {
        localStorage.setItem('public_theme', theme);
        document.cookie = 'public_theme=' + theme + '; path=/; max-age=31536000; SameSite=Lax';
    } catch (e) {}

    document.documentElement.setAttribute('data-public-theme', theme);
    if (document.body) {
        document.body.setAttribute('data-public-theme', theme);
    }

    // Update Dropdown Pill UI
    var currentNameEl = document.getElementById('themeCurrentName');
    var dotCurrentEl = document.querySelector('.theme-dot-current');
    if (theme === 'blue') {
        if (currentNameEl) currentNameEl.textContent = 'Biru SuperApp';
        if (dotCurrentEl) dotCurrentEl.style.background = 'linear-gradient(135deg, #38bdf8, #2563eb)';
    } else {
        if (currentNameEl) currentNameEl.textContent = 'Hijau Emerald';
        if (dotCurrentEl) dotCurrentEl.style.background = 'linear-gradient(135deg, #10b981, #059669)';
    }

    // Dispatch global event untuk komponen reaktif
    window.dispatchEvent(new CustomEvent('public-theme-changed', { detail: { theme: theme } }));
};
```

---

## 3. PEMETAAN SELEKTOR DUAL THEME

Untuk memastikan styling diterapkan dengan presisi tinggi:
1. `[data-public-theme="blue"] .paten-btn-primary`:
   - `background: var(--gradient-primary-btn);`
   - `box-shadow: 0 4px 18px rgba(2, 132, 199, 0.4);`
2. `[data-public-theme="green"] .paten-btn-primary`:
   - `background: var(--gradient-primary-btn);`
   - `box-shadow: 0 4px 18px rgba(4, 120, 87, 0.4);`
3. Elemen hero gradient, card borders, badge accents, dan focus ring otomatis mengikuti token semantik yang dideklarasikan pada `design-tokens.md`.

