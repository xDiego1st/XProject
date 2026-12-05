# 🔌 API Documentation
## REST API SURVEYOR

### Authentication
- **Method**: Bearer Token (Laravel Sanctum)
- **Static Token**: Untuk integrasi internal (`APP_STATIC_API_TOKEN`)
- **User Token**: Untuk akses per-user

### Base URL
- Production: `https://surveyor.pekanbaru.go.id/api`
- Local: `http://survayer.test/api`

### Dokumen
| No | Dokumen | Deskripsi |
|----|---------|-----------|
| 1 | [Authentication](./Authentication.md) | Auth methods (Sanctum, SSO) |
| 2 | [Authorization](./Authorization.md) | Role & permission checks |
| 3 | [Response Standard](./Response-Standard.md) | JSON response format |
| 4 | [Error Codes](./Error-Code.md) | Standard error codes |
| 5 | [OpenAPI](./OpenAPI.md) | OpenAPI/Swagger spec |

### Response Format
```json
{
    "success": true,
    "message": "Data retrieved successfully",
    "data": { ... },
    "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 100
    }
}
```

### Rate Limiting
- API: 60 requests/minute
- Login: 5 attempts/5 minutes
