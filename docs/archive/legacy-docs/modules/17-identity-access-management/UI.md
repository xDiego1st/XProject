# Identity & Access Management (IAM) Center — UI Design

## Module 17: UI Design Document

> **Versi**: 1.0.0 | **Tanggal**: 5 Juli 2026
> **Design System**: NioIcon + Custom Components
> **Responsive**: Mobile-first, Desktop-optimized

---

## 1. Prinsip Desain UI

### 1.1 Filosofi

IAM Center mengadopsi prinsip **"Clarity over Complexity"** — meskipun fitur sangat enterprise, UI harus tetap:
- **Intuitif** — Admin bisa memahami dan mengoperasikan tanpa training khusus
- **Visual** — Penggunaan warna, badge, dan icon untuk mempercepat pemahaman
- **Konsisten** — Mengikuti design patterns yang sudah ada di project SURVEYOR
- **Responsif** — Berfungsi baik di desktop maupun tablet/mobile

### 1.2 Color Coding

| Warna | Konteks |
|-------|---------|
| 🟢 `success` | Permission granted, active, enabled |
| 🔴 `danger` | Permission denied, blocked, error |
| 🟡 `warning` | Expiring soon, pending, caution |
| 🔵 `primary` | Default state, informational |
| ⚪ `secondary` | Inactive, disabled, inherited |
| 🟣 `purple/info` | Override, special permission |

---

## 2. Page Layout

### 2.1 IAM Dashboard

```
┌─────────────────────────────────────────────────────────────────────────┐
│  HEADER: "IAM Center — Dashboard"                        🔔 Admin ▼   │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  ┌─────────┐ ┌─────────┐ ┌─────────┐ ┌─────────┐ ┌─────────┐         │
│  │🎭 Roles │ │🔐 Perms │ │👥 Active│ │📋 Pending│ │🚩 Flags │         │
│  │    5    │ │   48    │ │ Sessions│ │ Requests │ │  Off    │         │
│  │         │ │         │ │   23    │ │    3     │ │   2     │         │
│  └─────────┘ └─────────┘ └─────────┘ └─────────┘ └─────────┘         │
│                                                                         │
│  ┌─────────┐ ┌─────────┐ ┌─────────┐                                  │
│  │👤 Users │ │🗺️ Scopes│ │❌ Deny  │                                  │
│  │  w/     │ │ Active  │ │Overrides│                                  │
│  │Override │ │    8    │ │    4    │                                  │
│  │  12     │ │         │ │         │                                  │
│  └─────────┘ └─────────┘ └─────────┘                                  │
│                                                                         │
│  ┌────────────────────────────┐  ┌──────────────────────────────────┐  │
│  │ 📊 Role Distribution       │  │ 📈 Login Activity (7 Days)       │  │
│  │                            │  │                                    │  │
│  │ ████████████ SA: 2         │  │  ▁▂▃▅▇▅▃                          │  │
│  │ ██████████ ADM: 5         │  │  Mon  Tue Wed Thu Fri Sat Sun     │  │
│  │ ████████ SUP: 8           │  │                                    │  │
│  │ ████████████████ OPR: 15  │  │  Total: 156 | Failed: 7           │  │
│  │ ██████████ VWR: 10        │  │                                    │  │
│  └────────────────────────────┘  └──────────────────────────────────┘  │
│                                                                         │
│  ┌──────────────────────────────────────────────────────────────────┐  │
│  │ 🔔 Recent IAM Activities                               View All │  │
│  ├──────────────────────────────────────────────────────────────────┤  │
│  │ 🟢 2m ago  │ Admin added allow override for Budi (report.export)│  │
│  │ 🟡 15m ago │ Role OPERATOR updated (+2 permissions)             │  │
│  │ 🔵 1h ago  │ Access request from Siti: "report.export"          │  │
│  │ 🔴 3h ago  │ Session revoked for Andi by Admin                  │  │
│  └──────────────────────────────────────────────────────────────────┘  │
│                                                                         │
│  ┌──────────────────────────────────────────────────────────────────┐  │
│  │ ⚡ Quick Actions                                                  │  │
│  │ [📋 New Role] [🔐 New Permission] [👤 Manage Override] [🔬 Sim] │  │
│  └──────────────────────────────────────────────────────────────────┘  │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

### 2.2 Role List Page

```
┌─────────────────────────────────────────────────────────────────────────┐
│  HEADER: "IAM Center — Roles"                 [+ New Role] 🔔 Admin ▼ │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  Search: [🔍 Cari role...                    ]  [Filter ▼]             │
│                                                                         │
│  ┌─ FilterPanel ─────────────────────────────────────────────────────┐ │
│  │ Status: [Semua ▼]  System: [Semua ▼]  Level: [Min ▼] - [Max ▼]  │ │
│  │                                                    [Reset] [Apply]│ │
│  └───────────────────────────────────────────────────────────────────┘ │
│                                                                         │
│  ┌── Table (TableUserList pattern) ──────────────────────────────────┐ │
│  │ ☐ │ Role            │ Level │ Permissions │ Users │ System │ Act  │ │
│  ├───┼─────────────────┼───────┼─────────────┼───────┼────────┼──────┤ │
│  │ ☐ │ 🔴 SUPER-ADMIN  │ 8     │ 48          │ 2     │ ✅ Yes │ •••  │ │
│  │ ☐ │ 🟡 ADMIN        │ 6     │ 35          │ 5     │ ✅ Yes │ •••  │ │
│  │ ☐ │ 🔵 SUPERVISOR   │ 5     │ 25          │ 8     │ ✅ Yes │ •••  │ │
│  │ ☐ │ 🟢 OPERATOR     │ 3     │ 15          │ 15    │ ✅ Yes │ •••  │ │
│  │ ☐ │ ⚪ VIEWER       │ 1     │ 5           │ 10    │ ✅ Yes │ •••  │ │
│  └───┴─────────────────┴───────┴─────────────┴───────┴────────┴──────┘ │
│                                                                         │
│  Showing 1-5 of 5 roles          [◀ Prev] [1] [Next ▶]                │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘

Action Menu (•••):
├── 👁️ View Detail
├── ✏️ Edit Role
├── 📋 Clone Role
├── ⚖️ Compare With...
├── 🔄 Sync Permissions
└── 🗑️ Delete Role (disabled if system)
```

### 2.3 Role Detail Page

```
┌─────────────────────────────────────────────────────────────────────────┐
│  HEADER: "Role: OPERATOR"                    [✏️ Edit] [📋 Clone]      │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  ┌─ Role Info Card ──────────────────────────────────────────────────┐ │
│  │ Name: OPERATOR    Level: 3    Color: 🟢 success                   │ │
│  │ Display: Operator  Icon: ni ni-user  System: ✅                   │ │
│  │ Description: Operator data entry, akses berdasarkan scope wilayah │ │
│  │ Users: 15    Permissions: 15                                       │ │
│  └───────────────────────────────────────────────────────────────────┘ │
│                                                                         │
│  ┌─ Tabs ────────────────────────────────────────────────────────────┐ │
│  │ [Permissions] [Users] [Change Log]                                 │ │
│  ├───────────────────────────────────────────────────────────────────┤ │
│  │                                                                    │ │
│  │  📁 User Management                                    [Toggle All]│ │
│  │  ├── ✅ user.view                                                 │ │
│  │  ├── ❌ user.create                                               │ │
│  │  ├── ❌ user.update                                               │ │
│  │  └── ❌ user.delete                                               │ │
│  │                                                                    │ │
│  │  📁 Data Warga                                         [Toggle All]│ │
│  │  ├── ✅ warga.view                                                │ │
│  │  ├── ✅ warga.create                                              │ │
│  │  ├── ✅ warga.update                                              │ │
│  │  ├── ❌ warga.delete                                              │ │
│  │  └── ❌ warga.export                                              │ │
│  │                                                                    │ │
│  │  📁 Survey Management                                  [Toggle All]│ │
│  │  ├── ✅ survey.view                                               │ │
│  │  ├── ✅ survey.create                                             │ │
│  │  ├── ❌ survey.approve                                            │ │
│  │  └── ❌ survey.export                                             │ │
│  │                                                                    │ │
│  │                                      [Save Changes] [Cancel]      │ │
│  └───────────────────────────────────────────────────────────────────┘ │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

### 2.4 User Access Override Page

```
┌─────────────────────────────────────────────────────────────────────────┐
│  HEADER: "User Override — Budi Santoso"                                 │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  ┌─ User Info ───────────────────────────────────────────────────────┐ │
│  │ 👤 Budi Santoso  │  📧 budi@mail.com  │  🎭 OPERATOR (Level 3)  │ │
│  │ 🗺️ Scope: Kecamatan Cilandak                                     │ │
│  └───────────────────────────────────────────────────────────────────┘ │
│                                                                         │
│  ┌─ Allow Overrides ─────────────────────────────────── [+ Add] ─────┐ │
│  │ Permission      │ Reason        │ Granted By │ Expires    │ Act   │ │
│  ├─────────────────┼───────────────┼────────────┼────────────┼───────┤ │
│  │ 🟢 report.export│ Proyek X      │ Admin      │ 31 Dec '26 │ 🗑️    │ │
│  │ 🟢 warga.import │ Data migrasi  │ Admin      │ Never      │ 🗑️    │ │
│  └─────────────────┴───────────────┴────────────┴────────────┴───────┘ │
│                                                                         │
│  ┌─ Deny Overrides ──────────────────────────────────── [+ Add] ─────┐ │
│  │ Permission      │ Reason        │ Granted By │ Expires    │ Act   │ │
│  ├─────────────────┼───────────────┼────────────┼────────────┼───────┤ │
│  │ 🔴 warga.update │ Probation     │ Admin      │ 01 Oct '26 │ 🗑️    │ │
│  └─────────────────┴───────────────┴────────────┴────────────┴───────┘ │
│                                                                         │
│  ┌─ Data Scopes ─────────────────────────────────────── [+ Add] ─────┐ │
│  │ Scope Type       │ Value             │ Label              │ Act   │ │
│  ├──────────────────┼───────────────────┼────────────────────┼───────┤ │
│  │ 🗺️ Kecamatan     │ cilandak          │ Kec. Cilandak      │ 🗑️    │ │
│  └──────────────────┴───────────────────┴────────────────────┴───────┘ │
│                                                                         │
│  ┌─ Effective Permissions ───────────────────────────────────────────┐ │
│  │                                                                    │ │
│  │ 📁 Data Warga                                                      │ │
│  │ ├── ✅ warga.view        (dari role)                              │ │
│  │ ├── ✅ warga.create      (dari role)                              │ │
│  │ ├── ❌ warga.update      (DENIED — override)                      │ │
│  │ ├── ❌ warga.delete      (tidak ada di role)                      │ │
│  │ ├── ❌ warga.export      (tidak ada di role)                      │ │
│  │ └── ✅ warga.import      (ALLOWED — override)                     │ │
│  │                                                                    │ │
│  │ 📁 Survey                                                          │ │
│  │ ├── ✅ survey.view       (dari role)                              │ │
│  │ └── ✅ survey.create     (dari role)                              │ │
│  │                                                                    │ │
│  │ 📁 Reports                                                         │ │
│  │ └── ✅ report.export     (ALLOWED — override)                     │ │
│  │                                                                    │ │
│  │ 🗺️ Data Scope: Kecamatan Cilandak                                 │ │
│  │                                                                    │ │
│  └───────────────────────────────────────────────────────────────────┘ │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

### 2.5 Permission Simulator Page

```
┌─────────────────────────────────────────────────────────────────────────┐
│  HEADER: "IAM Center — Permission Simulator"                            │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  ┌─ Simulator Input ─────────────────────────────────────────────────┐ │
│  │                                                                    │ │
│  │  User:        [🔍 Pilih user...                          ▼]       │ │
│  │  Permission:  [🔍 Pilih permission...                    ▼]       │ │
│  │  Context:     [Default ▼] (opsional: wilayah, module)             │ │
│  │                                                                    │ │
│  │                                          [▶ Simulate]             │ │
│  └───────────────────────────────────────────────────────────────────┘ │
│                                                                         │
│  ┌─ Result ──────────────────────────────────────────────────────────┐ │
│  │                                                                    │ │
│  │  ┌────────────────────────────────────────────────────────────┐   │ │
│  │  │  Result: ❌ DENIED                                          │   │ │
│  │  │                                                              │   │ │
│  │  │  User: Budi Santoso                                         │   │ │
│  │  │  Permission: warga.update                                   │   │ │
│  │  └────────────────────────────────────────────────────────────┘   │ │
│  │                                                                    │ │
│  │  Evaluation Trace:                                                │ │
│  │  ┌────┬────────────────────────────────────────┬────────┐        │ │
│  │  │ #  │ Layer                                   │ Result │        │ │
│  │  ├────┼────────────────────────────────────────┼────────┤        │ │
│  │  │ 1  │ Check Feature Flag: module_warga       │ ✅ ON   │        │ │
│  │  │ 2  │ Check Role: OPERATOR has warga.update  │ ✅ Yes  │        │ │
│  │  │ 3  │ Check Allow Override                   │ — None  │        │ │
│  │  │ 4  │ Check Deny Override                    │ ❌ DENY │        │ │
│  │  │    │ Reason: "Sedang dalam masa probation"  │         │        │ │
│  │  │    │ Granted by: Admin (01 Jul 2026)        │         │        │ │
│  │  │    │ Expires: 01 Oct 2026                   │         │        │ │
│  │  │ 5  │ Check Data Scope                       │ — N/A   │        │ │
│  │  ├────┼────────────────────────────────────────┼────────┤        │ │
│  │  │    │ FINAL RESULT                           │ ❌ DENY │        │ │
│  │  └────┴────────────────────────────────────────┴────────┘        │ │
│  │                                                                    │ │
│  │  💡 Deny override takes precedence over role permission.          │ │
│  │     Override akan kedaluwarsa pada 01 Oktober 2026.               │ │
│  │                                                                    │ │
│  └───────────────────────────────────────────────────────────────────┘ │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

### 2.6 Role Comparison Page

```
┌─────────────────────────────────────────────────────────────────────────┐
│  HEADER: "IAM Center — Role Comparison"                                 │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  Role A: [OPERATOR       ▼]    ⚖️    Role B: [SUPERVISOR    ▼]         │
│                                                                         │
│                                [▶ Compare]                              │
│                                                                         │
│  ┌─ Comparison Result ───────────────────────────────────────────────┐ │
│  │                                                                    │ │
│  │  Summary: Shared: 5 │ Only OPERATOR: 0 │ Only SUPERVISOR: 5      │ │
│  │                                                                    │ │
│  │  [All] [Differences Only] [Shared Only]                           │ │
│  │                                                                    │ │
│  │  ┌────────────────────┬───────────┬────────────┬─────────────┐   │ │
│  │  │ Permission          │ OPERATOR  │ SUPERVISOR │ Status       │   │ │
│  │  ├────────────────────┼───────────┼────────────┼─────────────┤   │ │
│  │  │ warga.view          │ ✅        │ ✅          │ ═ Shared     │   │ │
│  │  │ warga.create        │ ✅        │ ✅          │ ═ Shared     │   │ │
│  │  │ warga.update        │ ✅        │ ✅          │ ═ Shared     │   │ │
│  │  │ warga.delete        │ ❌        │ ✅          │ ▶ Only B     │   │ │
│  │  │ warga.export        │ ❌        │ ✅          │ ▶ Only B     │   │ │
│  │  │ survey.view         │ ✅        │ ✅          │ ═ Shared     │   │ │
│  │  │ survey.create       │ ✅        │ ✅          │ ═ Shared     │   │ │
│  │  │ survey.approve      │ ❌        │ ✅          │ ▶ Only B     │   │ │
│  │  │ report.view         │ ❌        │ ✅          │ ▶ Only B     │   │ │
│  │  │ report.generate     │ ❌        │ ✅          │ ▶ Only B     │   │ │
│  │  └────────────────────┴───────────┴────────────┴─────────────┘   │ │
│  │                                                                    │ │
│  └───────────────────────────────────────────────────────────────────┘ │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

### 2.7 Permission Matrix Page

```
┌─────────────────────────────────────────────────────────────────────────┐
│  HEADER: "IAM Center — Permission Matrix"        [💾 Export CSV]        │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  Filter Group: [All Groups ▼]                                           │
│                                                                         │
│  ┌─ Matrix Table (scrollable) ───────────────────────────────────────┐ │
│  │                 │ SA  │ ADM │ SUP │ OPR │ VWR │                   │ │
│  │ Permission      │ (8) │ (6) │ (5) │ (3) │ (1) │                   │ │
│  ├─────────────────┼─────┼─────┼─────┼─────┼─────┤                   │ │
│  │ 📁 User Mgmt    │     │     │     │     │     │                   │ │
│  │ user.view       │ [✅]│ [✅]│ [✅]│ [❌]│ [❌]│                   │ │
│  │ user.create     │ [✅]│ [✅]│ [❌]│ [❌]│ [❌]│                   │ │
│  │ user.update     │ [✅]│ [✅]│ [❌]│ [❌]│ [❌]│                   │ │
│  │ user.delete     │ [✅]│ [❌]│ [❌]│ [❌]│ [❌]│                   │ │
│  ├─────────────────┼─────┼─────┼─────┼─────┼─────┤                   │ │
│  │ 📁 Data Warga   │     │     │     │     │     │                   │ │
│  │ warga.view      │ [✅]│ [✅]│ [✅]│ [✅]│ [✅]│                   │ │
│  │ warga.create    │ [✅]│ [✅]│ [✅]│ [✅]│ [❌]│                   │ │
│  │ warga.update    │ [✅]│ [✅]│ [✅]│ [✅]│ [❌]│                   │ │
│  │ warga.delete    │ [✅]│ [✅]│ [✅]│ [❌]│ [❌]│                   │ │
│  │ warga.export    │ [✅]│ [✅]│ [✅]│ [❌]│ [❌]│                   │ │
│  │ warga.import    │ [✅]│ [✅]│ [❌]│ [❌]│ [❌]│                   │ │
│  ├─────────────────┼─────┼─────┼─────┼─────┼─────┤                   │ │
│  │ 📁 IAM Center   │     │     │     │     │     │                   │ │
│  │ iam.dashboard   │ [✅]│ [❌]│ [❌]│ [❌]│ [❌]│                   │ │
│  │ iam.roles.view  │ [✅]│ [❌]│ [❌]│ [❌]│ [❌]│                   │ │
│  │ iam.roles.manage│ [✅]│ [❌]│ [❌]│ [❌]│ [❌]│                   │ │
│  └─────────────────┴─────┴─────┴─────┴─────┴─────┘                   │ │
│                                                                         │
│  Legend: [✅] = Granted (click to revoke)  [❌] = Not granted (click)  │
│  ⚠️ Changes are saved immediately. Use with caution.                   │
│                                                                         │
│                                          [Save All Changes] [Reset]    │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

### 2.8 Login History Page

```
┌─────────────────────────────────────────────────────────────────────────┐
│  HEADER: "IAM Center — Login History"                                   │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  Search: [🔍 Cari user/IP...                  ]  [Filter ▼]            │
│                                                                         │
│  ┌─ FilterPanel ─────────────────────────────────────────────────────┐ │
│  │ User: [Semua ▼]  Status: [Semua ▼]  Date: [From] - [To]         │ │
│  │ Device: [Semua ▼]                              [Reset] [Apply]    │ │
│  └───────────────────────────────────────────────────────────────────┘ │
│                                                                         │
│  ┌── Table ──────────────────────────────────────────────────────────┐ │
│  │ User        │ Status  │ IP Address   │ Device     │ Location│Time│ │
│  ├─────────────┼─────────┼──────────────┼────────────┼─────────┼────┤ │
│  │ Budi S.     │ 🟢 OK   │ 192.168.1.10 │ Chrome/Win │ Jakarta │ 2m │ │
│  │ Siti R.     │ 🟢 OK   │ 10.0.0.5     │ Safari/Mac │ Bandung │ 15m│ │
│  │ unknown     │ 🔴 FAIL │ 45.33.22.11  │ Bot        │ Unknown │ 1h │ │
│  │ Andi P.     │ 🟡 LOCK │ 192.168.1.55 │ Firefox/Win│ Jakarta │ 3h │ │
│  └─────────────┴─────────┴──────────────┴────────────┴─────────┴────┘ │
│                                                                         │
│  Showing 1-20 of 1,245           [◀ Prev] [1] [2] [3] [Next ▶]       │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

### 2.9 Access Request Page

```
┌─────────────────────────────────────────────────────────────────────────┐
│  HEADER: "IAM Center — Access Requests"           [+ New Request]       │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  [All] [Pending (3)] [Approved] [Rejected]                              │
│                                                                         │
│  ┌── Table ──────────────────────────────────────────────────────────┐ │
│  │ # │ Requester  │ Type      │ Target        │ Priority│Status│Act │ │
│  ├───┼────────────┼───────────┼───────────────┼─────────┼──────┼────┤ │
│  │ 1 │ Siti R.    │ Perm Add  │ report.export │ 🟡 Med  │ ⏳   │ 👁️  │ │
│  │ 2 │ Budi S.    │ Scope Chg │ Kec. Kebayoran│ 🔵 Low  │ ⏳   │ 👁️  │ │
│  │ 3 │ Andi P.    │ Role Chg  │ SUPERVISOR    │ 🔴 High │ ⏳   │ 👁️  │ │
│  │ 4 │ Dewi A.    │ Perm Add  │ warga.export  │ 🔵 Low  │ ✅   │ 👁️  │ │
│  └───┴────────────┴───────────┴───────────────┴─────────┴──────┴────┘ │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

### 2.10 Feature Flag Manager Page

```
┌─────────────────────────────────────────────────────────────────────────┐
│  HEADER: "IAM Center — Feature Flags"             [+ New Flag]          │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  Filter Category: [All ▼]                                               │
│                                                                         │
│  ┌── Table ──────────────────────────────────────────────────────────┐ │
│  │ Key             │ Display Name      │ Category│ Global │ Targets │ │
│  ├─────────────────┼───────────────────┼─────────┼────────┼─────────┤ │
│  │ module_dashboard│ Module Dashboard  │ Module  │ 🟢 ON  │ 0       │ │
│  │ module_warga   │ Module Data Warga │ Module  │ 🟢 ON  │ 0       │ │
│  │ module_survey  │ Module Survey     │ Module  │ 🔴 OFF │ 2       │ │
│  │ bulk_export    │ Bulk Export       │ Feature │ 🟢 ON  │ 1       │ │
│  │ bulk_import    │ Bulk Import       │ Feature │ 🟢 ON  │ 0       │ │
│  │ beta_reports   │ Beta Reports      │ Beta    │ 🔴 OFF │ 3       │ │
│  └─────────────────┴───────────────────┴─────────┴────────┴─────────┘ │
│                                                                         │
│  💡 Toggle switch langsung di kolom "Global" untuk quick on/off.       │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## 3. Modal & Dialog Components

### 3.1 Add Override Modal

```
┌─────────────────────────────────────────────────┐
│  ➕ Add Permission Override                    ✕ │
├─────────────────────────────────────────────────┤
│                                                   │
│  Type:        ○ Allow   ● Deny                   │
│                                                   │
│  Permission:  [🔍 Search permission...      ▼]   │
│                                                   │
│  Reason: *    [                                ]  │
│               [                                ]  │
│                                                   │
│  Expires:     [📅 Select date...            ]    │
│               ☐ Never expires                     │
│                                                   │
│               [Cancel]  [Save Override]           │
│                                                   │
└─────────────────────────────────────────────────┘
```

### 3.2 Delete Confirmation Dialog (SweetAlert)

```
┌─────────────────────────────────────────────────┐
│                                                   │
│               ⚠️ Konfirmasi Hapus                │
│                                                   │
│  Anda akan menghapus role "CUSTOM_ROLE".         │
│                                                   │
│  Impact Analysis:                                 │
│  • 3 user akan kehilangan role ini               │
│  • 12 permissions akan di-revoke                 │
│                                                   │
│  Ketik nama role untuk konfirmasi:               │
│  [                                    ]          │
│                                                   │
│           [Batal]   [Hapus Permanen]             │
│                                                   │
└─────────────────────────────────────────────────┘
```

### 3.3 Access Request Review Modal

```
┌─────────────────────────────────────────────────┐
│  📋 Review Access Request #3                  ✕ │
├─────────────────────────────────────────────────┤
│                                                   │
│  Requester:  Andi Pratama                        │
│  Type:       Role Change                         │
│  Target:     SUPERVISOR                          │
│  Priority:   🔴 High                            │
│  Reason:     "Dipromosikan menjadi Supervisor    │
│               untuk wilayah Cilandak"            │
│                                                   │
│  Reviewer Notes:                                  │
│  [                                            ]  │
│  [                                            ]  │
│                                                   │
│  [Need Info]  [❌ Reject]  [✅ Approve]          │
│                                                   │
└─────────────────────────────────────────────────┘
```

---

## 4. Responsive Design

### 4.1 Breakpoints

| Breakpoint | Width | Behavior |
|-----------|-------|----------|
| Desktop | ≥ 1200px | Full layout, sidebar expanded, semua kolom tampil |
| Tablet | 768-1199px | Sidebar collapsed, kolom non-essential hidden |
| Mobile | < 768px | Sidebar drawer, card layout menggantikan table, stacked UI |

### 4.2 Mobile Adaptations

- **Permission Matrix** → Menjadi vertical list, bukan horizontal table
- **Role Comparison** → Stacked cards, bukan side-by-side columns
- **Filter Panel** → Collapsible accordion
- **Action buttons** → Floating action button (FAB) atau bottom sheet
- **Simulator trace** → Collapsible accordion per step

---

## 5. Component Library

### 5.1 Komponen Reusable

| Komponen | Deskripsi | Digunakan Di |
|----------|-----------|-------------|
| `PermissionBadge` | Badge ✅/❌ dengan tooltip source | Override, Matrix, Detail |
| `RoleBadge` | Badge warna role dengan level | Role List, User Override |
| `ScopeTag` | Tag wilayah/unit kerja | User Override, Dashboard |
| `StatusIndicator` | Indikator status on/off/pending | Feature Flag, Request |
| `OverrideSourceLabel` | Label sumber permission (role/allow/deny) | Effective Permission |
| `SimulatorTraceStep` | Step evaluation dengan status | Simulator |
| `AuditEventRow` | Baris event audit dengan icon | Audit Log |

---

*Dokumen ini mendefinisikan seluruh desain UI untuk Module 17 — IAM Center. Semua komponen mengikuti design system SURVEYOR yang sudah ada.*
