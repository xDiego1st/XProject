# 🧪 Testing Documentation
## Strategi Pengujian SURVEYOR

### Testing Stack
| Tool | Purpose |
|------|---------|
| PHPUnit | Unit & Feature tests |
| Laravel Test | HTTP tests, database assertions |
| Pest (future) | BDD-style testing |
| Laravel Dusk (future) | Browser testing |

### Test Structure
```
tests/
├── Unit/
│   ├── Models/
│   ├── Services/
│   └── Traits/
├── Feature/
│   ├── Auth/
│   ├── Survey/
│   ├── System/     ← Phase 5 tests
│   └── Api/
└── Integration/
    └── Database/
```

### Dokumen
| No | Dokumen | Deskripsi |
|----|---------|-----------|
| 1 | [Unit Test](./Unit-Test.md) | Model, service, trait tests |
| 2 | [Feature Test](./Feature-Test.md) | HTTP endpoint tests |
| 3 | [Integration Test](./Integration-Test.md) | Cross-module tests |
| 4 | [Performance Test](./Performance-Test.md) | Load & stress tests |
| 5 | [Security Test](./Security-Test.md) | Penetration & vulnerability |
| 6 | [UAT](./UAT.md) | User acceptance testing |

### Coverage Target
- Critical paths: ≥ 80%
- Overall: ≥ 60%
- New modules (Phase 5): ≥ 70%
