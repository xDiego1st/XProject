# 📏 Standards — Index Standar Pengembangan xProject (`ProjectStarter v2.1`)

> **Status:** **MANDATORY** untuk seluruh AI Coding Agent & Developer **xProject**  
> **Single Source of Truth (SSOT):** [`AGENTS.md`](../../AGENTS.md) | [`.agents/rules/index.md`](../../.agents/rules/index.md)

---

## Prinsip Utama

**PRD mendefinisikan kebutuhan bisnis. Global project rules mendefinisikan standar implementasi. Keduanya WAJIB dipenuhi secara otomatis melalui 7-Gate PRD Compliance Protocol.**

---

## Daftar Dokumen Standar Aktif (`docs/standards/`)

| Dokumen Standar | Cakupan Utama | Prioritas |
| :--- | :--- | :---: |
| [**09 — Mandatory UI/UX & PRD Governance Standard**](./09-Mandatory-UI-UX-And-PRD-Governance-Standard.md) | **Standar Induk UI/UX**: Rule 1 SweetAlert2, Rule 2 ToastMagic, Rule 3 Searchable Select2 + Clear (`X`), Modal Standar, **Reusable Component Registry (98 Blade + 30 Traits)**, **Mandatory 7-Gate PRD Protocol**, & Master Checklist | **CRITICAL / MUST** |
| [**10 — Responsive UI/UX & Cross-Viewport Standard**](./10-Responsive-UI-UX-And-Cross-Viewport-Standard.md) | **Standar Responsif Lintas-Viewport**: Unified Breakpoint Strategy (BS5/DashLite/Tailwind), Viewport Meta, Single-Gutter Container, Flexbox Footer, Executive Header Grid, Metric Cards, Sticky-Left Empty State, Select2 Clear (`X`), Modal/SweetAlert2/ToastMagic Mobile Containment & Acceptance Criteria | **CRITICAL / MUST** |
| [**Custom Table Pagination Standard**](./custom-table-pagination.md) | `<x-custom.table.pagination>` (`layouts.pagination-custom`), `WithCustomPagination`, `$show = [10,25,50,100,250]`, Dual-Theme & mobile touch targets | **MUST** |
| [**05 — Table & Cross-Page Bulk Standard**](./05-Table-Standard.md) | Anatomi tabel 7-bagian, `WithBulkAction` (Gmail Exclusion Model), `<x-custom.table.{toolbar,filter-panel,selection-banner,trash-banner}>`, bulk action SweetAlert2 | **MUST** |
| [**06 — Smooth Page Transition & Anti-FOUC PRD**](./06-Smooth-Page-Transition-PRD.md) | Anti-FOUC head CSS, dimensi stabil (`CLS < 0.02`), Livewire morphing halus & micro-progress bar | **MUST** |
| [**07 — Progressive Shimmer & Admin Performance PRD**](./07-Progressive-Shimmer-And-Admin-Performance-PRD.md) | App-Shell First (`< 50ms`, `<= 5` query), `WithProgressiveDeferredLoad`, `HasShimmerPlaceholder`, `<x-custom.shimmer.*>`, & optimasi SQL | **MUST** |
| [**08 — Database Slow Query Audit & Optimization PRD**](./08-Database-Slow-Query-Audit-And-Optimization-PRD.md) | Predikat SARGable, indeks FK/parsial PostgreSQL, eliminasi N+1 & single-pass SQL aggregation | **MUST** |

### Dokumen Aturan & Konvensi Terkait
- **Root AI Agent SSOT:** [`AGENTS.md`](../../AGENTS.md) (`CLAUDE.md`, `.cursor/rules/00-xproject-mandatory-standards.mdc`, `.github/copilot-instructions.md`)
- **Domain Rules Index (`.agents/rules/`):** [`.agents/rules/index.md`](../../.agents/rules/index.md) — termasuk [`sweetalert-dialogs.md`](../../.agents/rules/30-components/sweetalert-dialogs.md), [`toastmagic-notifications.md`](../../.agents/rules/30-components/toastmagic-notifications.md), dan [`select2-standards.md`](../../.agents/rules/30-components/select2-standards.md)
- **Coding Conventions & Module Dev:** [`docs/development/coding-conventions.md`](../development/coding-conventions.md) | [`docs/development/module-development.md`](../development/module-development.md)
- **Laporan Audit Forensik UI/UX & Governance:** [`docs/audit/ui-ux-standards-and-agent-governance-audit.md`](../audit/ui-ux-standards-and-agent-governance-audit.md) | [`docs/audit/responsive-ui-ux-audit-and-viewport-qa.md`](../audit/responsive-ui-ux-audit-and-viewport-qa.md)

---

## Quick Reference: Table, Filter, Confirmation & Toast Standard

```php
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use App\Traits\WithSweetAlert;
use Livewire\Component;

class ExampleTableList extends Component
{
    use WithCustomPagination, WithProgressiveDeferredLoad, WithTableFilter, WithSweetAlert;

    protected function filterDefinitions(): array { ... }

    // Gunakan 'type' => 'select2' (BUKAN 'select' native!) dan kirim via :filterFields="$this->filterFields()"
    public function filterFields(): array { ... }

    // WAJIB mengembalikan Query Builder (bukan Paginator)
    public function search() { ... }

    public function render()
    {
        $paginator = $this->readyToLoad
            ? $this->search()->paginate($this->perPage, ['*'], 'page')
            : null;

        if ($paginator) {
            $this->totalData = $paginator->total();
        }

        return view('livewire.modules.example-table-list', [
            'data' => $paginator,
        ])->layout('layouts.base')->layoutData(['title' => 'Judul Halaman']);
    }
}
```
