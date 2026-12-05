# Production-Grade Laravel 13 + Livewire 4 Agent Skills System

This directory documents the project-specific Agent Skills designed for the **SELARAS Pekanbaru** application running on **Laravel 13.x**, **Livewire 4.x**, and **PHP 8.5**.

---

## 1. Overview of Skills

| Skill Name | Directory Location | Primary Purpose | When to Activate |
| :--- | :--- | :--- | :--- |
| **`livewire-architecture`** | [`.agents/skills/livewire-architecture/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/.agents/skills/livewire-architecture/SKILL.md) | Component design, separation of concerns, and state organization. | When designing new components, choosing between full-page vs nested components, organizing services, or managing events. |
| **`livewire-performance`** | [`.agents/skills/livewire-performance/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/.agents/skills/livewire-performance/SKILL.md) | Diagnosing & fixing slow Livewire requests, large snapshots, and N+1 queries. | When diagnosing laggy inputs, high payload sizes, slow database queries, or optimizing large dynamic forms (50–100 fields). |
| **`livewire-dynamic-forms`** | [`.agents/skills/livewire-dynamic-forms/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/.agents/skills/livewire-dynamic-forms/SKILL.md) | Building and maintaining metadata-driven and schema-based form engines. | When handling database-driven forms, cascading/dependent dropdowns (Kecamatan/Kelurahan), dynamic validation, or file uploads. |
| **`livewire-security`** | [`.agents/skills/livewire-security/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/.agents/skills/livewire-security/SKILL.md) | Hardening components against parameter tampering, IDOR, and unauthorized actions. | When writing mutations, approvals, payment handlers, checking authorization with Policies/Gates, or validating public properties with `#[Locked]`. |
| **`livewire-testing`** | [`.agents/skills/livewire-testing/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/.agents/skills/livewire-testing/SKILL.md) | Automated testing with PHPUnit for Livewire components. | When writing Feature tests, testing validation errors, verifying authorization barriers, testing file uploads, or writing regression tests. |
| **`laravel-safe-refactoring`** | [`.agents/skills/laravel-safe-refactoring/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/.agents/skills/laravel-safe-refactoring/SKILL.md) | Zero-regression refactoring protocol across dependencies. | When modifying shared models, refactoring services/traits, changing database relations, or restructuring routes. |
| **`livewire-ui-ux-integration`** | [`.agents/skills/livewire-ui-ux-integration/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/.agents/skills/livewire-ui-ux-integration/SKILL.md) | Polished UI integration with Tailwind CSS 3 and Alpine.js. | When building responsive layouts, adding `wire:loading` indicators, handling empty/error states, or wrapping JS widgets with `wire:ignore`. |

---

## 2. Complementing Laravel Boost and UI UX Pro Max

The skills work together in a synergistic hierarchy:

```
┌─────────────────────────────────────────────────────────────────┐
│                       Google Antigravity                        │
└────────────────────────────────┬────────────────────────────────┘
                                 │
     ┌───────────────────────────┼───────────────────────────┐
     ▼                           ▼                           ▼
┌──────────────┐        ┌──────────────────┐        ┌──────────────────┐
│Laravel Boost │        │  Livewire Skills │        │  UI UX Pro Max   │
│(Ecosystem API│        │  (SELARAS Domain │        │  (Design Systems │
│& Tool MCPs)  │        │   Architecture)  │        │   & Tokens)      │
└──────────────┘        └──────────────────┘        └──────────────────┘
```

1. **Laravel Boost**: Provides official framework rules, version syntax, and live MCP tools (`database-query`, `search-docs`, `browser-logs`).
2. **SELARAS Livewire Skills**: Provides deep repository-specific architectural rules, dynamic form traits (`WithFormDinamis`), database scoping, and security practices.
3. **UI UX Pro Max**: Provides design intelligence, typography pairs, WCAG accessibility rules, and Tailwind styling guidance.

---

## 3. Skill Activation Combinations

To optimize token efficiency and avoid loading unnecessary context:

* **New Livewire Feature**: `livewire-architecture` + `livewire-security` + `livewire-testing`
* **Dynamic Form Enhancement**: `livewire-dynamic-forms` + `livewire-performance` + `livewire-security`
* **Diagnosing Slow Component**: `livewire-performance` + `livewire-testing`
* **UI Redesign / Polish**: `livewire-ui-ux-integration` + `ui-ux-pro-max`
* **Refactoring Existing Code**: `laravel-safe-refactoring` + corresponding domain skill
* **Security & Permission Audit**: `livewire-security` + `livewire-testing`

---

## 4. How to Verify Discovery by Antigravity

Antigravity scans `.agents/skills/` at workspace root. Each skill must contain a `SKILL.md` file with valid YAML frontmatter:

```yaml
---
name: skill-name
description: "Clear description explaining triggers and purpose"
---
```

To verify:
1. Ensure the skill folder resides inside `.agents/skills/<skill-name>/`.
2. Confirm `SKILL.md` contains valid `name` and `description` headers.
3. Check Antigravity system prompt or run inspection tools to see the skill listed under `Available skills`.

---

## 5. Version-Specific Constraints (Laravel 13 & Livewire 4)

1. **PHP 8.5 Attributes**:
   - Use `#[Locked]`, `#[Computed]`, `#[On('event')]`, `#[Validate('...')]`, `#[Url]`.
   - Do NOT use legacy Livewire 2 syntax like `protected $listeners` or `protected $rules`.
2. **Livewire 4 Model Binding**:
   - `wire:model` is deferred by default.
   - Do NOT use deprecated `wire:model.defer`.
   - Use `wire:model.live` or `wire:model.blur` only when server reactivity is needed.
3. **Event Dispatching**:
   - Always use `$this->dispatch('event', param: $val)`.
   - Never use `$this->emit()`.
4. **Testing Framework**:
   - Always use **PHPUnit** extending `Tests\TestCase`.
   - Do not switch to Pest syntax without explicit approval.

---

## 6. Example Prompts for Common Development Tasks

### Task 1: Building a New Operator Mobile Livewire Screen
> *"Saya ingin membuat komponen Livewire baru untuk operator lapangan melihat rute armada hari ini. Gunakan skill `livewire-architecture`, `livewire-security`, dan `livewire-ui-ux-integration`. Pastikan ada loading state dan otorisasi role operator."*

### Task 2: Optimizing the Public Booking Form
> *"Halaman `/superapp/booking` terasa lambat saat memilih kecamatan dan mengunggah berkas. Gunakan skill `livewire-performance` dan `livewire-dynamic-forms` untuk menganalisis payload dan query N+1."*

### Task 3: Refactoring Status Transitions Safely
> *"Kami perlu mengubah alur status pada `LlttStatusHistory` dan `LlttSubmission`. Aktifkan skill `laravel-safe-refactoring` dan `livewire-testing` untuk memastikan tidak ada pemesanan yang rusak dan buat tes regresinya."*
