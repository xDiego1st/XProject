# Modul 31: Dynamic Form Auto-Fill Dummy & One-Click Submit (Local Dev Only)

## Ringkasan Eksekutif
Modul ini menyediakan kapabilitas pengisian data dummy secara otomatis (*auto-fill*) berbasis data realistis wilayah Kota Pekanbaru khusus pada lingkungan lokal developer (`app()->environment('local')`). Modul ini menghilangkan hambatan pengujian manual form panjang dan form bersarang (*nested repeaters*), serta menyediakan tombol jalan pintas satu-klik untuk langsung mengajukan permohonan layanan publik.

## Berkas Dokumentasi
- [Product Requirements Document (PRD)](./PRD.md)

## Berkas Utama Implementasi
- Engine Auto-Fill: [`App\Services\DinamisForm\DynamicFormAutoFillService`](../../app/Services/DinamisForm/DynamicFormAutoFillService.php)
- Universal Trait: [`App\Traits\DinamisForm\WithFormDinamisAutoFill`](../../app/Traits/DinamisForm/WithFormDinamisAutoFill.php)
- Blade View Dynamic Form: [`resources/views/components/custom/forms/dinamis-form.blade.php`](../../resources/views/components/custom/forms/dinamis-form.blade.php)
- Blade View Booking Publik: [`resources/views/livewire/public/booking/index.blade.php`](../../resources/views/livewire/public/booking/index.blade.php)
- Unit Testing: [`tests/Unit/Services/DynamicFormAutoFillServiceTest.php`](../../tests/Unit/Services/DynamicFormAutoFillServiceTest.php)
