# System Settings — Module PRD
## Module 12: System Settings (Enhanced)
> **Priority**: P1 | **Sprint**: 5.5 | **Effort**: 5 days | **Access**: SUPER-ADMIN

### Features
| Feature | Priority | Description |
|---------|----------|-------------|
| Global Config | Must | Manage WebSettings key-value pairs |
| Feature Flags | Should | Toggle fitur on/off tanpa deploy |
| Email Config | Must | SMTP settings, test email |
| WA Config | Must | WA Gateway URL, token, test |
| Appearance | Should | Logo, title, favicon, color scheme |
| API Rate Limit | Should | Configure rate limiting |
| Sidebar Config | Must | Reference ke config/sidebar.php yang sudah ada |

Extends model `WebSettings` yang sudah ada dengan UI management.

### Acceptance Criteria
1. Semua WebSettings bisa dikelola dari UI
2. Feature flags berfungsi
3. Test email/WA berhasil dari UI
