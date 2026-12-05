# 🎨 UI Documentation
## Design System SURVEYOR

### Component Library
| No | Dokumen | Deskripsi |
|----|---------|-----------|
| 1 | [Design System](./Design-System.md) | Foundation design system |
| 2 | [Color System](./Color-System.md) | Palet warna dan penggunaan |
| 3 | [Typography](./Typography.md) | Font families dan hierarchy |
| 4 | [Iconography](./Iconography.md) | NioIcon library reference |
| 5 | [Components](./Components.md) | Reusable blade components |
| 6 | [TableUserList](./TableUserList.md) | Template/contoh table list standard |
| 7 | [FilterPanel](./FilterPanel.md) | Reusable filter panel component |
| 8 | [Modal Standard](./Modal-Standard.md) | Modal dialog patterns |
| 9 | [Form Standard](./Form-Standard.md) | Form input patterns |
| 10 | [Dashboard Layout](./Dashboard-Layout.md) | Dashboard layout grid |

### Key Components
- **Table List**: `WithCustomPagination` trait → pagination, sorting, search, bulk actions
- **Filter Panel**: `WithTableFilter` trait → reusable filter definitions + UI
- **SweetAlert**: `WithSweetAlert` trait → confirmation dialogs, notifications
- **Select2**: Enhanced dropdown with search
- **Modal**: Bootstrap modal with Livewire integration

### Color Palette
| Color | Usage | CSS Class |
|-------|-------|-----------|
| Primary (#6576ff) | Links, primary actions | bg-primary |
| Success (#1ee0ac) | Positive status, verified | bg-success |
| Danger (#e85347) | Error, rejected, critical | bg-danger |
| Warning (#f4bd0e) | Caution, pending | bg-warning |
| Info (#09c2de) | Informational | bg-info |
