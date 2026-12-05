<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Laravel\Telescope\TelescopeApplicationServiceProvider;

/*
 * |--------------------------------------------------------------------------
 * | Console Routes
 * |--------------------------------------------------------------------------
 * |
 * | This file is where you may define all of your Closure based console
 * | commands. Each Closure is bound to a command instance allowing a
 * | simple approach to interacting with each command's IO methods.
 * |
 */

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('scheduler-tasks:reconcile')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer()
    ->description('Rekonsiliasi tugas latar belakang TrackedJob yang terhenti atau kehilangan heartbeat.');

Schedule::command('model:prune', [
    '--path' => [
        'app/Models',
        'app/Platform',
        'app/Extensions',
    ],
])
    ->daily()
    ->withoutOverlapping()
    ->onOneServer()
    ->description('Model Pruning: Menghapus baris data usang (expired / retensi) lintas Models, Platform, dan Extensions.');

Schedule::command('sanctum:prune-expired --hours=24')
    ->daily()
    ->withoutOverlapping()
    ->onOneServer()
    ->description('Membersihkan token Sanctum yang sudah kedaluwarsa lebih dari 24 jam secara terjadwal.');

if (class_exists(TelescopeApplicationServiceProvider::class)) {
    Schedule::command('telescope:prune --hours=48')
        ->daily()
        ->withoutOverlapping()
        ->onOneServer()
        ->description('Menghapus data telescope yang lebih tua dari 48 jam.');
}

Schedule::command('notifications:clean --days=60')
    ->monthlyOn(1, '02:00')
    ->withoutOverlapping()
    ->onOneServer()
    ->description('Membersihkan notifikasi lama lebih dari 60 hari.');

Schedule::command('audit:archive')
    ->daily()
    ->withoutOverlapping()
    ->onOneServer()
    ->description('Mengarsipkan log audit sistem yang melewati masa retensi ke penyimpanan terenkripsi beserta manifest SHA-256.');

Schedule::command('audit:ensure-partitions --months-ahead=3')
    ->monthlyOn(1, '00:30')
    ->withoutOverlapping()
    ->onOneServer()
    ->description('Memastikan partisi bulanan PostgreSQL system_audit_logs siap hingga 3 bulan ke depan.');

Schedule::command('storage:purge-quarantine')
    ->dailyAt('04:00')
    ->withoutOverlapping()
    ->onOneServer()
    ->description('Membersihkan berkas karantina storage yang telah melewati masa retensi.');

if (config('platform.extensions.visitor_analytics.enabled', true)) {
    Schedule::command('visitors:prune')
        ->dailyAt('03:30')
        ->withoutOverlapping()
        ->onOneServer()
        ->description('Memangkas log analitik kunjungan (web_analytics_visits) yang melewati masa retensi.');
}

Schedule::command('backup:run')
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->onOneServer()
    ->description('Menjalankan pencadangan otomatis aplikasi dan basis data via Spatie Backup.');

Schedule::command('backup:clean')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->onOneServer()
    ->description('Membersihkan arsip cadangan lama sesuai kebijakan retensi Spatie Backup.');

Schedule::command('db:monitor-snapshot')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->onOneServer()
    ->description('Mengambil snapshot metrik database secara berkala dan mengevaluasi anomali koneksi/deadlock.');

if (config('platform.extensions.campaigns.enabled', true)) {
    Schedule::command('campaigns:dispatch')
        ->everyMinute()
        ->withoutOverlapping()
        ->onOneServer()
        ->description('Mengirimkan kampanye notifikasi terjadwal yang telah jatuh tempo.');
}

Schedule::command('iam:expire-overrides')
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer()
    ->description('Menonaktifkan otomatis IAM user overrides berbatas waktu yang telah kedaluwarsa.');
