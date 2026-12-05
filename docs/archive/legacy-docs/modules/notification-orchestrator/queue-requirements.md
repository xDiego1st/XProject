# Queue & Worker Requirements

## 1. Konfigurasi Antrean (Queue)

Seluruh pengiriman WhatsApp dan pemrosesan kampanye massal dikelola melalui antrean asinkron untuk menjaga responsivitas aplikasi dan menghindari *rate limit* Waku API.

| Nama Queue | Job Class Terkait | Prioritas | Keterangan |
|---|---|---|---|
| `notifications` | `SendWhatsAppNotification` | Tinggi | Pengiriman pesan transaksional & kampanye ke Waku API |
| `default` | `ProcessNotificationCampaignJob`, `SendBroadcastNotificationJob` | Standar | Pemrosesan *chunking* audiens dan persiapan pengiriman |

---

## 2. Konfigurasi Supervisor (Produksi)

Tambahkan konfigurasi berikut pada file Supervisor server (misal `/etc/supervisor/conf.d/sidak-notifications.conf`):

```ini
[program:sidak-notifications-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/sidak/artisan queue:work redis --queue=notifications,default --sleep=3 --tries=3 --max-time=3600 --timeout=120
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/sidak/storage/logs/notifications-worker.log
stopwaitsecs=3600
```

---

## 3. Penjadwalan Tugas (Cron / Scheduler)

Pastikan Cron server menjalankan scheduler Laravel setiap menit:

```cron
* * * * * cd /var/www/sidak && php artisan schedule:run >> /dev/null 2>&1
```

Perintah scheduler berikut telah didaftarkan di `routes/console.php`:
- `notifications:dispatch-scheduled-campaigns`: Berjalan setiap menit (`everyMinute()`) untuk meluncurkan kampanye terjadwal yang telah melewati waktu `scheduled_at`.
