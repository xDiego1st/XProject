# Implementasi Kartu Statistik Interaktif

## 1. Integrasi Livewire Event Handling
Setiap kartu pada `resources/views/livewire/page/login/dashboard.blade.php` dilengkapi dengan tombol aksi yang memanggil method controller:
```blade
<button type="button" 
        wire:click="openCategoryModal('pending_kelurahan')" 
        class="dash-stat-btn dash-stat-btn--amber">
    <span>Lihat Data</span>
    <em class="icon ni ni-arrow-right"></em>
</button>
```

Pada `App\Livewire\Page\Login\Dashboard`, method `openCategoryModal` memancarkan event Livewire secara spesifik:
```php
public function openCategoryModal(string $category): void
{
    $this->dispatch('open-dashboard-data-modal', category: $category);
}
```

Komponen modal `App\Livewire\Dashboard\DashboardDataModal` mendengarkan event ini melalui attribute `#[On('open-dashboard-data-modal')]`:
```php
#[On('open-dashboard-data-modal')]
public function openModal(string $category): void
{
    $this->category = $category;
    $this->isOpen = true;
    $this->search = '';
    $this->resetPage();
    $this->configureCategoryMeta($category);
}
```

---

## 2. Skeleton Loading State
Untuk mencegah terjadinya UI layout shift saat data agregasi masih dihitung di background:
- Komponen Livewire dashboard mengawali rendering dengan `$readyToLoad = false`.
- Blade menampilkan skeleton shimmer placeholder:
```blade
@if ($readyToLoad)
    <div class="dash-stat-value dash-stat-value--blue">
        {{ number_format($data['total_survey'] ?? 0, 0, ',', '.') }}
    </div>
@else
    <div class="skeleton-box" style="width: 50%; height: 28px; margin-top: 5px;"></div>
@endif
```
- Begitu siklus `wire:init="loadDataInit"` selesai, data angka muncul secara mulus.

---

## 3. Dark Mode Compliance via 5 Quad-Ancestor Selectors
Sesuai standar aplikasi pada `@.agents/rules/20-admin/dark-mode-standard.md`, seluruh kartu statistik mengimplementasikan styling dark mode tanpa inline background statis yang rentan bocor putih:
```css
.dark-mode .dash-stat-card,
[data-theme="dark"] .dash-stat-card,
[data-bs-theme="dark"] .dash-stat-card,
html.dark-mode .dash-stat-card,
body.dark-mode .dash-stat-card {
    background: #141c2b !important;
    border-color: #232f45 !important;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2) !important;
}
```
Hasil uji visual menunjukkan kartu memiliki kontras sempurna pada mode gelap dengan warna angka menyala lembut (`#60a5fa`, `#fbbf24`, `#34d399`, dsb.).
