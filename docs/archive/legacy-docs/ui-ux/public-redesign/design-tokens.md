# DESIGN TOKENS & CSS VARIABLES
## Design System PATEN e-Surat Pekanbaru

Sistem token warna dan komponen dikonfigurasikan agar merespons atribut root `[data-public-theme="blue"]` dan `[data-public-theme="green"]` secara instan tanpa reload browser.

---

## 1. SEMANTIC COLOR TOKENS

```css
/* ==========================================================================
   DEFAULT / THEME B: EMERALD GREEN (Civil & Fresh Government)
   ========================================================================== */
:root,
[data-public-theme="green"] {
    /* Brand Primary */
    --color-primary: #047857;           /* Emerald 700 */
    --color-primary-hover: #065f46;     /* Emerald 800 */
    --color-primary-active: #064e3b;    /* Emerald 900 */
    --color-primary-light: #10b981;     /* Emerald 500 */
    --color-primary-soft: #ecfdf5;      /* Emerald 50 */
    --color-primary-border: #a7f3d0;    /* Emerald 200 */
    --color-primary-rgb: 4, 120, 87;

    /* Secondary & Accent */
    --color-secondary: #0f766e;         /* Teal 700 */
    --color-secondary-soft: #f0fdfa;    /* Teal 50 */
    --color-accent: #10b981;            /* Emerald 500 */
    --color-accent-soft: rgba(16, 185, 129, 0.12);
    --color-accent-glow: rgba(16, 185, 129, 0.45);

    /* Gradients */
    --gradient-hero: linear-gradient(135deg, #022c22 0%, #064e3b 50%, #065f46 100%);
    --gradient-hero-card: linear-gradient(135deg, rgba(6, 78, 59, 0.9) 0%, rgba(4, 120, 87, 0.75) 100%);
    --gradient-primary-btn: linear-gradient(135deg, #059669 0%, #047857 100%);
    --gradient-cta-banner: linear-gradient(135deg, #022c22 0%, #064e3b 60%, #047857 100%);

    /* Surfaces & Backgrounds */
    --color-bg-page: #f8fafc;           /* Slate 50 */
    --color-bg-surface: #ffffff;
    --color-bg-surface-elevated: #ffffff;
    --color-bg-muted: #f1f5f9;          /* Slate 100 */

    /* Typography */
    --color-text-main: #0f172a;          /* Slate 900 */
    --color-text-muted: #475569;         /* Slate 600 */
    --color-text-dim: #94a3b8;           /* Slate 400 */
    --color-text-inverse: #ffffff;

    /* Borders & Outlines */
    --color-border: #e2e8f0;             /* Slate 200 */
    --color-border-subtle: #f1f5f9;      /* Slate 100 */

    /* Badges & Accents */
    --badge-primary-bg: #ecfdf5;
    --badge-primary-text: #047857;
    --badge-primary-border: #a7f3d0;
}

/* ==========================================================================
   THEME A: BLUE SUPERAPP (Modern, Digital Government Platform)
   ========================================================================== */
[data-public-theme="blue"] {
    /* Brand Primary */
    --color-primary: #0284c7;           /* Sky 600 / Blue */
    --color-primary-hover: #0369a1;     /* Sky 700 */
    --color-primary-active: #075985;    /* Sky 800 */
    --color-primary-light: #38bdf8;     /* Sky 400 */
    --color-primary-soft: #f0f9ff;      /* Sky 50 */
    --color-primary-border: #bae6fd;    /* Sky 200 */
    --color-primary-rgb: 2, 132, 199;

    /* Secondary & Accent */
    --color-secondary: #2563eb;         /* Blue 600 */
    --color-secondary-soft: #eff6ff;    /* Blue 50 */
    --color-accent: #38bdf8;            /* Sky 400 / Cyan */
    --color-accent-soft: rgba(56, 189, 248, 0.15);
    --color-accent-glow: rgba(56, 189, 248, 0.5);

    /* Gradients */
    --gradient-hero: linear-gradient(135deg, #0b1528 0%, #0f274a 50%, #1e3a8a 100%);
    --gradient-hero-card: linear-gradient(135deg, rgba(15, 39, 74, 0.9) 0%, rgba(2, 132, 199, 0.75) 100%);
    --gradient-primary-btn: linear-gradient(135deg, #0284c7 0%, #1d4ed8 100%);
    --gradient-cta-banner: linear-gradient(135deg, #0b1528 0%, #1e3a8a 60%, #0284c7 100%);

    /* Surfaces & Backgrounds */
    --color-bg-page: #f8fafc;
    --color-bg-surface: #ffffff;
    --color-bg-surface-elevated: #ffffff;
    --color-bg-muted: #f1f5f9;

    /* Typography */
    --color-text-main: #0f172a;
    --color-text-muted: #475569;
    --color-text-dim: #94a3b8;
    --color-text-inverse: #ffffff;

    /* Borders & Outlines */
    --color-border: #e2e8f0;
    --color-border-subtle: #f1f5f9;

    /* Badges & Accents */
    --badge-primary-bg: #f0f9ff;
    --badge-primary-text: #0284c7;
    --badge-primary-border: #bae6fd;
}
```

---

## 2. SHADOWS & ELEVATION

```css
:root {
    --shadow-xs: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    --shadow-sm: 0 2px 6px -1px rgba(0, 0, 0, 0.06), 0 2px 4px -2px rgba(0, 0, 0, 0.06);
    --shadow-md: 0 6px 16px -2px rgba(0, 0, 0, 0.08), 0 3px 6px -3px rgba(0, 0, 0, 0.06);
    --shadow-lg: 0 12px 28px -4px rgba(0, 0, 0, 0.10), 0 6px 12px -6px rgba(0, 0, 0, 0.08);
    --shadow-xl: 0 20px 40px -8px rgba(0, 0, 0, 0.14);
    --shadow-primary: 0 6px 20px -2px rgba(var(--color-primary-rgb), 0.35);
    --shadow-primary-hover: 0 10px 28px -3px rgba(var(--color-primary-rgb), 0.50);
}
```

---

## 3. TYPOGRAPHY SCALE

- **Font Sans (Body):** `'Inter', system-ui, -apple-system, BlinkMacSystemFont, sans-serif`
- **Font Display (Headings & Eyebrows):** `'Outfit', 'Inter', sans-serif`
- **Font Mono (Nomor Surat, Registrasi, NIK):** `'JetBrains Mono', 'Fira Code', 'Courier New', monospace`

### Skala Hierarki Tipografi:
| Level | Font Size (Desktop) | Font Size (Mobile) | Weight | Line Height |
|---|---|---|---|---|
| Display Hero | 48px – 56px | 32px – 36px | 900 (Black) | 1.15 |
| H1 Page Title | 36px – 40px | 26px – 28px | 800 (ExtraBold) | 1.2 |
| H2 Section Title | 28px – 32px | 22px – 24px | 800 (ExtraBold) | 1.25 |
| H3 Card Title | 18px – 20px | 16px – 17px | 700 (Bold) | 1.35 |
| H4 Subtitle | 15px – 16px | 14px – 15px | 700 (Bold) | 1.4 |
| Body Text | 14px – 15px | 13px – 14px | 400 (Regular) | 1.6 |
| Body Small / Excerpt | 12px – 13px | 12px | 400 / 500 | 1.5 |
| Micro Badge / Pill | 10px – 11px | 10px | 700 (Bold) | 1.2 |

