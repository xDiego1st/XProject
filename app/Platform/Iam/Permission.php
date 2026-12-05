<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\Iam\IamPermissionGroup;
use App\Models\Iam\IamPermissionGroupItem;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    protected $table = 'permissions';

    public function getMorphClass(): string
    {
        return \App\Models\Permission::class;
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(IamPermissionGroup::class, 'group_id');
    }

    /**
     * Relasi ke group items (untuk mengetahui permission ini masuk ke group mana).
     */
    public function groupItems(): HasMany
    {
        return $this->hasMany(IamPermissionGroupItem::class, 'permission_id', 'id');
    }

    public function getHumanLabelAttribute(): string
    {
        $name = $this->name;

        $known = [
            'dashboard.view' => 'Lihat Dashboard & Ringkasan',
            'menu.dashboard' => 'Akses Menu Dashboard',
            'users.view' => 'Lihat Daftar Pengguna',
            'users.create' => 'Tambah Pengguna Baru',
            'users.update' => 'Ubah Data Pengguna',
            'users.delete' => 'Hapus Akun Pengguna',
            'users.export' => 'Ekspor Data Pengguna',
            'menu.users' => 'Akses Menu Manajemen Pengguna',
            'services.view' => 'Lihat Katalog Layanan',
            'services.manage' => 'Kelola Katalog Layanan & SOP',
            'surveys.view' => 'Lihat & Isi Form Dinamis',
            'surveys.manage' => 'Kelola Skema Form Dinamis',
            'iam.view' => 'Lihat Dashboard IAM & Akses',
            'iam.manage' => 'Kelola Peran & Izin Pengguna',
            'iam.overrides' => 'Kelola Pengecualian Izin Pengguna',
            'iam.audit_logs' => 'Lihat Log Audit Keamanan',
            'iam.security_settings' => 'Kelola Kebijakan Keamanan IAM',
            'system.view' => 'Lihat Status Sistem & Health',
            'system.manage' => 'Kelola System Center & Konfigurasi',
            'cloud_storage.view' => 'Lihat Cloud Storage Center',
            'cloud_storage.manage' => 'Kelola Cloud Storage & Bucket',
            'web_settings.view' => 'Lihat Pengaturan Web',
            'web_settings.manage' => 'Kelola Pengaturan Identitas Web',
            'signature.view' => 'Lihat Status & Riwayat TTD',
            'signature.sign' => 'Lakukan Penandatanganan Dokumen (TTD)',
            'signature.manage' => 'Kelola Konfigurasi & Sertifikat TTD',
            'reports.view' => 'Lihat Laporan & Statistik',
            'reports.export' => 'Ekspor Laporan & Berkas',
        ];

        if (isset($known[$name])) {
            return $known[$name];
        }

        $parts = explode('.', $name);
        if (count($parts) === 2) {
            $prefix = Str::title(str_replace(['_', '-'], ' ', $parts[0]));
            $action = match ($parts[1]) {
                'view', 'read', 'index' => 'Lihat',
                'create', 'store', 'add' => 'Tambah',
                'update', 'edit' => 'Ubah',
                'delete', 'destroy' => 'Hapus',
                'manage' => 'Kelola',
                'export', 'download' => 'Ekspor',
                'import' => 'Impor',
                'sign' => 'Tanda Tangan',
                default => Str::title(str_replace(['_', '-'], ' ', $parts[1])),
            };

            return "{$action} {$prefix}";
        }

        return Str::headline(str_replace(['.', '_', '-'], ' ', $name));
    }

    public function getIsDangerousAttribute(): bool
    {
        $name = strtolower($this->name);

        return Str::contains($name, ['delete', 'destroy', 'purge', 'security', 'signature.sign', 'iam.manage', 'system.manage']);
    }

    public function getSensitivityLevelAttribute(): string
    {
        if ($this->is_dangerous) {
            return 'High-Risk';
        }

        $name = strtolower($this->name);
        if (Str::contains($name, ['manage', 'update', 'edit', 'export', 'overrides'])) {
            return 'Sensitive';
        }

        return 'Normal';
    }
}
