# SELARAS DEVELOPMENT RULES
# LIVEWIRE, ALPINE.JS, MODAL & LOADING STANDARDS

These rules are mandatory for all new features, bug fixes, refactoring, and UI development in Selaras.

## 1. CORE ARCHITECTURE PRINCIPLE

Always separate client-side UI interactions from server-side business operations.

Use:
- Alpine.js for client-side interactions and UI state.
- Livewire for server-side operations and reactive server data.
- Blade components for reusable UI structures.

Never use a server request when a client-side operation is sufficient.

## 2. MODAL RULES — MANDATORY

### 2.1 Client-side modal lifecycle

ALL modal open/close interactions MUST be client-side.

Mandatory:
- Use Alpine.js x-data for modal visibility.
- Use x-show for visibility where appropriate.
- Use x-transition for animations.
- Use @click for open and close interactions.
- Support Escape key.
- Support backdrop click according to modal configuration.
- Support focus management.
- Prevent unnecessary body scrolling.

PROHIBITED:
- Using wire:click to open a modal.
- Using wire:click to close a modal.
- Calling Livewire methods solely to change modal visibility.
- Using $wire.entangle solely for modal visibility.
- Triggering unnecessary Livewire requests when opening or closing modals.
- Reloading an entire page to close a modal.
- Using server-side state for purely visual modal interactions.

### 2.2 Reusable modal requirement

ALWAYS reuse the shared modal component when an equivalent component exists.

Before creating a new modal:
1. Inspect existing reusable modal components.
2. Check whether the existing component supports the required configuration.
3. Extend the shared component when appropriate.
4. Create a separate specialized component only when there is a justified architectural reason.

Do not duplicate modal markup across modules.

All modals must follow consistent:
- Header.
- Title.
- Description.
- Close button.
- Body.
- Footer.
- Spacing.
- Responsive behavior.
- Animation.
- Accessibility.

### 2.3 Modal event handling

Use client-side Alpine events or an established shared modal controller.

Modal open and close events must not trigger unnecessary server requests.

Avoid duplicate global event listeners and ensure correct component lifecycle behavior.

### 2.4 Modal form behavior

When a modal contains a form:

- Keep modal visibility client-side.
- Use Livewire for validation and persistence.
- Keep the modal open when validation fails.
- Close the modal only after successful server confirmation.
- Reset create form state according to the established reset strategy.
- Preserve edit form state when validation fails.
- Display validation errors inside the modal.
- Display loading feedback while server operations execute.

Never close a modal optimistically before a database operation has succeeded.

## 3. BUTTON LOADING RULES — MANDATORY

EVERY BUTTON THAT TRIGGERS A LIVEWIRE SERVER ACTION MUST HAVE A LOADING STATE.

This is mandatory for all modules without exception.

Examples:
- Save.
- Update.
- Delete.
- Search.
- Export.
- Import.
- Upload.
- Approve.
- Reject.
- Submit.
- Bulk actions.
- Generate reports.
- Other Livewire actions.

Each server-action button must:

1. Display a loading indicator while the request is running.
2. Disable itself during the request.
3. Prevent duplicate submissions.
4. Use a specific wire:target whenever possible.
5. Restore its normal state after completion.
6. Maintain accessible loading feedback.

Preferred implementation:

<button
    type="submit"
    wire:loading.attr="disabled"
    wire:target="save"
>
    <span wire:loading.remove wire:target="save">
        Save
    </span>

    <span wire:loading wire:target="save">
        Processing...
    </span>
</button>

Adapt the syntax to the actual installed Livewire version.

### 3.1 Loading state consistency

Use a consistent loading indicator throughout Selaras.

Prefer shared reusable components or a standardized button pattern.

Examples:
- Simpan → Menyimpan...
- Update → Memperbarui...
- Hapus → Menghapus...
- Export → Mengekspor...
- Import → Mengimpor...
- Upload → Mengunggah...
- Generate → Membuat...

### 3.2 Important exception: client-side buttons

Buttons that do not trigger a server request do NOT require wire:loading.

Examples:
- Open modal.
- Close modal.
- Cancel.
- Toggle dropdown.
- Switch tab.
- Toggle client-side UI.
- Navigate through ordinary links.

These actions must remain instant and client-side.

NEVER add unnecessary wire:click or wire:loading to purely client-side buttons.

## 4. LIVEWIRE PERFORMANCE RULES

- Avoid unnecessary component re-rendering.
- Avoid unnecessary hydration.
- Avoid excessive Livewire events.
- Use wire:key correctly in loops.
- Use debounce for search when appropriate.
- Avoid querying large datasets unnecessarily.
- Use pagination for large datasets.
- Use eager loading to prevent N+1 queries.
- Avoid repeatedly executing identical queries.
- Use computed properties when appropriate.
- Avoid unnecessary entanglement.
- Avoid sending large data collections to the browser.
- Use lazy loading for expensive components when appropriate.
- Avoid full-page refreshes when targeted updates are sufficient.

## 5. ALPINE.JS RULES

Use Alpine.js for:
- Modal visibility.
- Dropdown.
- Tabs.
- Accordion.
- Tooltip.
- Popover.
- Client-side toggle.
- UI transitions.
- Temporary UI state.
- Client-side interactions.

Do not use Livewire for interactions that can be completed entirely in the browser.

Avoid:
- Excessive x-data nesting.
- Duplicate Alpine stores.
- Unnecessary $watch.
- Unnecessary entangle.
- Conflicting Alpine and Livewire state.
- Direct DOM manipulation that conflicts with Livewire morphing.

Use x-cloak where needed to prevent UI flashing.

Use x-ignore only when justified and when the consequences for Livewire DOM updates are understood.

## 6. REUSABLE COMPONENT RULES

Before creating new UI markup, inspect the existing component library.

Prefer reusable and configurable components for:
- Modal.
- Button.
- Data table.
- Form input.
- Select.
- Search.
- Filter.
- Dropdown.
- Confirmation dialog.
- Status badge.
- Page header.
- Breadcrumb.
- Loading indicator.
- Empty state.
- Notifications.

Components should support configuration through props, slots, or a clearly defined interface.

Do not create a separate component for every minor variation.

Do not create giant components with excessive conditional logic.

Balance reusability with maintainability.

## 7. CLEAN CODE RULES

- Follow DRY.
- Follow SOLID where appropriate.
- Avoid duplicate business logic.
- Avoid duplicate queries.
- Avoid duplicate UI markup.
- Avoid unnecessarily long methods.
- Avoid unnecessary abstractions.
- Avoid dead code.
- Avoid unused dependencies.
- Maintain consistent naming.
- Maintain clear separation of concerns.

Never refactor working code without understanding its existing business logic.

## 8. SECURITY RULES

- Always authorize sensitive Livewire actions server-side.
- Never trust client-side state for authorization.
- Validate all user inputs server-side.
- Do not expose sensitive data through public properties unnecessarily.
- Prevent IDOR.
- Validate uploaded files.
- Protect destructive operations.
- Never assume that hiding a button means an operation is authorized.

## 9. COMPATIBILITY RULES

Before implementing:
- Verify Laravel version.
- Verify Livewire version.
- Verify Alpine.js version.
- Inspect installed packages.
- Inspect existing component architecture.

Never use APIs from a different framework version without verification.

Do not install duplicate packages.

Do not replace existing working implementations without a clear technical justification.

## 10. PRE-COMMIT CHECKLIST

Before completing any feature, verify:

[ ] Modal open is client-side.
[ ] Modal close is client-side.
[ ] No unnecessary Livewire request occurs for visual interactions.
[ ] Shared modal component is reused.
[ ] Server-action buttons have loading indicators.
[ ] Server-action buttons are disabled during requests.
[ ] Double submission is prevented.
[ ] Validation errors are displayed correctly.
[ ] Modal remains open on validation failure.
[ ] Modal closes after successful submission.
[ ] Table updates without unnecessary full-page refresh.
[ ] No unnecessary Livewire re-rendering.
[ ] Authorization remains server-side.
[ ] Existing business logic is preserved.
[ ] No duplicated component implementation is introduced.
[ ] Regression tests pass.

## 11. FINAL RULE

When implementing any new feature in Selaras, ALWAYS apply these standards automatically.

Do not wait for the developer to remind you.

If an existing implementation violates these rules, identify the issue and recommend a safe migration.

Do not introduce a new architectural pattern without first checking whether the project already has an equivalent implementation.

These rules are mandatory for all future development.