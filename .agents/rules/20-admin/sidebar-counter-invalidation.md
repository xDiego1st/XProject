# 📊 MANDATORY RULE: Real-Time Sidebar Counter Invalidation & Cache Matrix Protocol

When modifying any submission, user, or workflow status records in SELARAS, the sidebar counting badges (`SidebarCounterBadge`) MUST ALWAYS reflect real-time totals without requiring full page reload or suffering from stale cache data.

---

## 1. Zero Stale Counter Guarantee (Cache Invalidation)
- Whenever a submission is soft-deleted, restored, permanently deleted, created, or has its `status_key` / `service_id` updated:
  - The counter matrix cache `SubmissionSidebarRegistry::COUNTER_CACHE_KEY` MUST be immediately flushed via:
    ```php
    SubmissionSidebarRegistry::clearCounterCache();
    ```
- This MUST be enforced across:
  1. `app/Models/LlttSubmission.php` in `booted()` (`created`, `updated`, `deleted`, `restored`, `forceDeleted`).
  2. `app/Observers/LlttSubmissionObserver.php`.
  3. Action methods in `app/Livewire/Lltt/Submission/SubmissionIndex.php` (`deleteSubmission`, `restoreSubmission`, `forceDeleteSubmission`).
  4. Bulk action processing in `app/Traits/WithBulkAction.php` and `app/Jobs/Tracked/BulkLogicActionJob.php`.

---

## 2. Mandatory Real-Time Event Dispatching
- Livewire page components that execute state transitions or deletions MUST dispatch the following events upon successful execution:
  ```php
  $this->dispatch('refresh-sidebar-counters');
  $this->dispatch('refreshSubmissionList');
  ```
- Because sidebar items are wrapped in persistent container (`x-persist="sidebar"`), `#[On('refresh-sidebar-counters')]` inside `SidebarCounterBadge` is the ONLY mechanism that commands the sidebar DOM to re-render.

---

## 3. High Performance Aggregation (Zero N+1 Queries)
- ❌ **NEVER** write individual `COUNT(*)` queries inside sidebar loop items.
- ✅ **ALWAYS** use the single aggregated SQL matrix provided by `SubmissionSidebarRegistry::getCounterMatrix()`:
  ```sql
  SELECT service_id, UPPER(TRIM(status_key)) as status_key, COUNT(*) as total
  FROM lltt_submissions
  WHERE deleted_at IS NULL
  GROUP BY service_id, UPPER(TRIM(status_key));
  ```
- Resolution of counters for all 20+ badges on the sidebar MUST resolve in $O(1)$ memory lookup from the cached matrix.

---

## 4. Seamless Reactive DOM Morphing (No Fragile Runtime Scripts)
- Sidebar counter badges use clean, native Livewire Blade without inline getters or complex Alpine state expressions that can fail evaluation:
  ```blade
  <div class="sidebar-counter-wrapper">
      <span class="nk-menu-badge {{ $counterConfig['badge_class'] ?? '' }} {{ ($count ?? 0) === 0 ? 'count-zero' : 'count-positive' }}">{{ $count ?? 0 }}</span>
  </div>
  ```
- Livewire reconciles and morphs only the changed counter number upon receiving `refresh-sidebar-counters` without layout repaint or CLS.

