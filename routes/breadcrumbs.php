<?php

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

/*
 * |--------------------------------------------------------------------------
 * | 1. CORE BACKEND & ADMIN DASHBOARD
 * |--------------------------------------------------------------------------
 */

// Root Admin Dashboard
Breadcrumbs::for('admin.dashboard', function (BreadcrumbTrail $trail) {
    $trail->push('Dashboard', route('admin.dashboard'));
});

// Profil Pengguna
Breadcrumbs::for('admin.profile.show', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Profil Saya', route('admin.profile.show'));
});

Breadcrumbs::for('admin.account.my-activity', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Aktivitas Saya', route('admin.account.my-activity'));
});

Breadcrumbs::for('admin.account.notification-preferences', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Preferensi Notifikasi', route('admin.account.notification-preferences'));
});

// Manajemen Akun Pengguna
Breadcrumbs::for('admin.users.index', function (BreadcrumbTrail $trail, $role = 'all') {
    $trail->parent('admin.dashboard');
    $label = ($role && $role !== 'all') ? 'Daftar Akun ('.ucfirst($role).')' : 'Daftar Pengguna';
    $trail->push($label, route('admin.users.index', ['role' => $role]));
});

Breadcrumbs::for('admin.users.show', function (BreadcrumbTrail $trail, $id) {
    $trail->parent('admin.users.index');
    $trail->push('Detail Pengguna', route('admin.users.show', $id));
});

// Pengaturan Web & Notifikasi
Breadcrumbs::for('admin.settings.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Pengaturan Website', route('admin.settings.index'));
});

Breadcrumbs::for('admin.notifications.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Pusat Notifikasi', route('admin.notifications.index'));
});

Breadcrumbs::for('admin.signature.settings', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Pengaturan Tanda Tangan (TTD)', route('admin.signature.settings'));
});

/*
 * |--------------------------------------------------------------------------
 * | 2. FORM DINAMIS & KATALOG LAYANAN
 * |--------------------------------------------------------------------------
 */
Breadcrumbs::for('admin.forms.services.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Manajemen Katalog Layanan', route('admin.forms.services.index'));
});

Breadcrumbs::for('admin.forms.services.schema', function (BreadcrumbTrail $trail, $id) {
    $trail->parent('admin.forms.services.index');
    $trail->push('Pembangun Formulir Layanan', route('admin.forms.services.schema', $id));
});

Breadcrumbs::for('admin.forms.services.status', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.forms.services.index');
    $trail->push('Pengaturan Status & Alur SOP', route('admin.forms.services.status'));
});

Breadcrumbs::for('admin.forms.services.status.service', function (BreadcrumbTrail $trail, $id) {
    $trail->parent('admin.forms.services.index');
    $trail->push('Pengaturan Status & Alur SOP', route('admin.forms.services.status.service', $id));
});

// Dynamic Forms Studio (Standalone Extension)
Breadcrumbs::for('admin.forms.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Dynamic Forms', route('admin.forms.index'));
});

Breadcrumbs::for('admin.forms.builder', function (BreadcrumbTrail $trail, $id) {
    $trail->parent('admin.forms.index');
    $trail->push('Schema Builder', route('admin.forms.builder', $id));
});

Breadcrumbs::for('admin.forms.submissions', function (BreadcrumbTrail $trail, $id) {
    $trail->parent('admin.forms.index');
    $trail->push('Submissions', route('admin.forms.submissions', $id));
});

Breadcrumbs::for('admin.forms.report', function (BreadcrumbTrail $trail, $id) {
    $trail->parent('admin.forms.index');
    $trail->push('Laporan & Statistik', route('admin.forms.report', $id));
});

// Dynamic form view
Breadcrumbs::for('admin.forms.fill', function (BreadcrumbTrail $trail, $slug, $id = null) {
    $trail->parent('admin.dashboard');
    $trail->push('Formulir Dinamis', route('admin.forms.fill', array_filter(['slug' => $slug, 'id' => $id])));
});

/*
 * |--------------------------------------------------------------------------
 * | 5. MANAJEMEN HAK AKSES & IDENTITAS (IAM)
 * |--------------------------------------------------------------------------
 */
Breadcrumbs::for('admin.iam.access.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Pengaturan Akses Pengguna', route('admin.iam.access.index'));
});

Breadcrumbs::for('admin.iam.roles.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Manajemen Peran (Role)', route('admin.iam.roles.index'));
});

Breadcrumbs::for('admin.iam.roles.show', function (BreadcrumbTrail $trail, $id) {
    $trail->parent('admin.iam.roles.index');
    $trail->push('Detail Peran', route('admin.iam.roles.show', $id));
});

Breadcrumbs::for('admin.iam.permissions.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Daftar Izin (Permissions)', route('admin.iam.permissions.index'));
});

Breadcrumbs::for('admin.iam.permission-groups.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.iam.permissions.index');
    $trail->push('Kelompok Izin', route('admin.iam.permission-groups.index'));
});

Breadcrumbs::for('admin.iam.overrides.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Pengecualian Izin Pengguna', route('admin.iam.overrides.index'));
});

Breadcrumbs::for('admin.iam.feature-flags.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Feature Flags', route('admin.iam.feature-flags.index'));
});

Breadcrumbs::for('admin.iam.feature-flags.show', function (BreadcrumbTrail $trail, $id) {
    $trail->parent('admin.iam.feature-flags.index');
    $trail->push('Detail Feature Flag', route('admin.iam.feature-flags.show', $id));
});

Breadcrumbs::for('admin.iam.scopes.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Cakupan Wilayah Data', route('admin.iam.scopes.index'));
});

Breadcrumbs::for('admin.iam.access-requests.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Permohonan Akses', route('admin.iam.access-requests.index'));
});

Breadcrumbs::for('admin.iam.access-requests.show', function (BreadcrumbTrail $trail, $id) {
    $trail->parent('admin.iam.access-requests.index');
    $trail->push('Tinjau Permohonan Akses', route('admin.iam.access-requests.show', $id));
});

Breadcrumbs::for('admin.iam.audit-logs.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Log Audit Keamanan IAM', route('admin.system.audit.index', ['stream' => 'IAM']));
});

Breadcrumbs::for('admin.iam.simulator.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Access Simulator & Debugger', route('admin.iam.simulator.index'));
});

Breadcrumbs::for('admin.iam.settings.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Pengaturan Keamanan IAM', route('admin.iam.settings.index'));
});

/*
 * |--------------------------------------------------------------------------
 * | 7. PUSAT SISTEM & PEMANTAUAN INFRASTRUKTUR
 * |--------------------------------------------------------------------------
 */
Breadcrumbs::for('admin.system.overview', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Pusat Pemantauan Sistem', route('admin.system.overview'));
});

Breadcrumbs::for('admin.system.queue.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Pemantau Antrean Tugas', route('admin.system.queue.index'));
});

Breadcrumbs::for('admin.system.scheduler.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Pemantau Jadwal Otomatis', route('admin.system.scheduler.index'));
});

Breadcrumbs::for('admin.system.logs.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Application Log Viewer', route('admin.system.logs.index'));
});

Breadcrumbs::for('admin.system.notifications.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Pusat Notifikasi Sistem', route('admin.system.notifications.index'));
});

Breadcrumbs::for('admin.system.whatsapp-templates.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Format Pesan WhatsApp', route('admin.system.whatsapp-templates.index'));
});

Breadcrumbs::for('admin.system.letter-formats.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Format Penomoran Surat', route('admin.system.letter-formats.index'));
});

Breadcrumbs::for('admin.system.database.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Pemantau Basis Data', route('admin.system.database.index'));
});

Breadcrumbs::for('admin.system.backup.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Pusat Cadangan Data', route('admin.system.backup.index'));
});

Breadcrumbs::for('admin.system.storage.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Pusat Penyimpanan Berkas', route('admin.system.storage.index'));
});

Breadcrumbs::for('admin.system.security.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Pusat Keamanan & Firewall', route('admin.system.security.index'));
});

Breadcrumbs::for('admin.system.audit.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Unified Audit Explorer', route('admin.system.audit.index'));
});

Breadcrumbs::for('admin.system.audit-trail.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Unified Audit Explorer', route('admin.system.audit-trail.index'));
});

Breadcrumbs::for('admin.system.visitor-device.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Trafik Pengunjung & Perangkat', route('admin.system.visitor-device.index'));
});

Breadcrumbs::for('admin.system.access-keys.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Manajemen Kunci Akses API', route('admin.system.access-keys.index'));
});

Breadcrumbs::for('admin.system.organization-units.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Unit Organisasi', route('admin.system.organization-units.index'));
});

// Cloud Storage Management
Breadcrumbs::for('admin.system.storage.dashboard', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Status Penyimpanan Cloud', route('admin.system.storage.dashboard'));
});

Breadcrumbs::for('admin.system.storage.providers.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.storage.dashboard');
    $trail->push('Penyedia Cloud Storage', route('admin.system.storage.providers.index'));
});

Breadcrumbs::for('admin.system.storage.providers.create', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.storage.providers.index');
    $trail->push('Hubungkan Penyedia Baru', route('admin.system.storage.providers.create'));
});

Breadcrumbs::for('admin.system.storage.providers.settings', function (BreadcrumbTrail $trail, $id) {
    $trail->parent('admin.system.storage.providers.index');
    $trail->push('Pengaturan Penyedia Cloud', route('admin.system.storage.providers.settings', $id));
});

Breadcrumbs::for('admin.system.storage.queue.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.storage.dashboard');
    $trail->push('Antrean Unggah Cloud', route('admin.system.storage.queue.index'));
});

Breadcrumbs::for('admin.system.storage.browser.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.storage.dashboard');
    $trail->push('Penjelajah Berkas Cloud', route('admin.system.storage.browser.index'));
});

Breadcrumbs::for('admin.extensions.campaigns.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Notification Campaigns', route('admin.extensions.campaigns.index'));
});

Breadcrumbs::for('admin.account.access-requests', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Pengajuan Akses Saya', route('admin.account.access-requests'));
});

Breadcrumbs::for('admin.system.short-urls.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Short URLs', route('admin.system.short-urls.index'));
});

Breadcrumbs::for('admin.system.announcements.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Announcement Center', route('admin.system.announcements.index'));
});

Breadcrumbs::for('admin.system.workflows.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Workflow Studio', route('admin.system.workflows.index'));
});

Breadcrumbs::for('admin.system.webhooks.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Webhooks Hub', route('admin.system.webhooks.index'));
});

Breadcrumbs::for('admin.system.documents.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Document Center', route('admin.system.documents.index'));
});

Breadcrumbs::for('admin.system.reports.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.dashboard');
    $trail->push('Report Builder', route('admin.system.reports.index'));
});

Breadcrumbs::for('admin.system.sso-oidc.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('Enterprise SSO (OIDC)', route('admin.system.sso-oidc.index'));
});

Breadcrumbs::for('admin.system.ai-assistant.index', function (BreadcrumbTrail $trail) {
    $trail->parent('admin.system.overview');
    $trail->push('AI Diagnostics & Copilot', route('admin.system.ai-assistant.index'));
});
