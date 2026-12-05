# Architecture — README

## Arsitektur Teknis SURVEYOR

> **Versi**: 2.0.0 | **Tanggal**: 26 Juni 2026

---

## Overview

Arsitektur SURVEYOR dibangun menggunakan **Laravel 12** dengan **Livewire 4** sebagai layer interaktif. Sistem ini mengikuti prinsip Clean Architecture dengan pemisahan jelas antara Presentation, Application, Domain, dan Infrastructure layer.

### Architecture Diagram

```
┌─────────────────────────────────────────────────────────────────────┐
│                        CLIENT (Browser)                             │
│                    HTML/CSS/JS + Livewire WS                        │
└────────────────────────────┬────────────────────────────────────────┘
                             │ HTTPS (TLS 1.3)
┌────────────────────────────┴────────────────────────────────────────┐
│                         NGINX (Reverse Proxy)                       │
│                    Rate Limiting │ Static Files │ SSL               │
└────────────────────────────┬────────────────────────────────────────┘
                             │
┌────────────────────────────┴────────────────────────────────────────┐
│                    LARAVEL 12 APPLICATION                           │
├─────────────────────────────────────────────────────────────────────┤
│                                                                      │
│  ┌─ PRESENTATION LAYER ──────────────────────────────────────────┐  │
│  │  Livewire Components │ Blade Views │ API Controllers          │  │
│  │  Middleware │ Form Requests │ Resources                       │  │
│  └─────────────────────────────┬─────────────────────────────────┘  │
│                                │                                     │
│  ┌─ APPLICATION LAYER ────────┴──────────────────────────────────┐  │
│  │  Traits (WithCustomPagination, WithTableFilter, etc.)         │  │
│  │  Services (SidebarService, DashboardService, etc.)            │  │
│  │  Jobs (BackupJob, DetectAnomalyJob, BulkActionJob)            │  │
│  │  Events & Listeners │ Observers │ Policies                    │  │
│  └─────────────────────────────┬─────────────────────────────────┘  │
│                                │                                     │
│  ┌─ DOMAIN LAYER ─────────────┴──────────────────────────────────┐  │
│  │  Models (User, SurveyAnswer, KkAnggota, MapBlock, etc.)       │  │
│  │  Scopes (ScopedQuery, ScopedByWilayahName)                    │  │
│  │  Rules │ Exceptions │ Value Objects                            │  │
│  └─────────────────────────────┬─────────────────────────────────┘  │
│                                │                                     │
│  ┌─ INFRASTRUCTURE LAYER ─────┴──────────────────────────────────┐  │
│  │  PostgreSQL 16 + PostGIS │ Redis 7 │ File Storage             │  │
│  │  Queue (Redis) │ Session (Redis) │ Cache (Redis)              │  │
│  │  WhatsApp Gateway │ SSO OAuth │ Google Maps API               │  │
│  └───────────────────────────────────────────────────────────────┘  │
│                                                                      │
└─────────────────────────────────────────────────────────────────────┘
                             │
┌────────────────────────────┴────────────────────────────────────────┐
│                    SUPERVISOR (Process Manager)                     │
│              Queue Workers │ Scheduler │ Horizon (future)           │
└─────────────────────────────────────────────────────────────────────┘
```

### Key Patterns

| Pattern | Implementation | Location |
|---------|---------------|----------|
| Reusable Table Component | `WithCustomPagination` trait | `app/Traits/WithCustomPagination.php` |
| Reusable Filter Panel | `WithTableFilter` trait | `app/Traits/WithTableFilter.php` |
| Dynamic Sidebar | `SidebarService` + `config/sidebar.php` | `app/Services/Sidebar/` |
| Role-Based Access | Spatie Permission + Policies | `app/Policies/` |
| Background Jobs | Queue + `WithJobProgress` trait | `app/Jobs/`, `app/Traits/` |
| Notification | Multi-channel (WA, Email, In-app) | `app/Models/Notification.php` |
| Geospatial | PostGIS + MVT tiles | `app/Services/MapBlockService.php` |
| Config-Driven | `config/*.php` files | `config/sidebar.php`, `config/roles.php` |

---

## Dokumen Detail

| No | Dokumen | Deskripsi |
|----|---------|-----------|
| 01 | [System Architecture](./01-System-Architecture.md) | Arsitektur keseluruhan sistem |
| 02 | [Clean Architecture](./02-Clean-Architecture.md) | Penerapan clean arch di Laravel |
| 03 | [Module Architecture](./03-Module-Architecture.md) | Arsitektur modular |
| 04 | [Livewire Architecture](./04-Livewire-Architecture.md) | Pola komponen Livewire |
| 05 | [Service Layer](./05-Service-Layer.md) | Business logic layer |
| 06 | [Repository Layer](./06-Repository-Layer.md) | Data access layer |
| 07 | [Event-Driven Architecture](./07-Event-Driven-Architecture.md) | Events dan listeners |
| 08 | [Queue Architecture](./08-Queue-Architecture.md) | Background jobs dan queue |
| 09 | [Cache Architecture](./09-Cache-Architecture.md) | Redis caching strategy |
| 10 | [Security Architecture](./10-Security-Architecture.md) | Keamanan sistem |
| 11 | [Disaster Recovery](./11-Disaster-Recovery-Architecture.md) | DR strategy |
