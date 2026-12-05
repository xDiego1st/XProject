/**
 * IAM Access Editor Alpine Component
 * Manages client-side permission matrix toggling, dirty checking, group selection, and search filtering.
 */
export function iamAccessEditor(config = {}) {
    return {
        selected: Array.isArray(config.selected) ? [...config.selected] : [],
        original: Array.isArray(config.selected) ? [...config.selected] : [],
        isSuperAdmin: Boolean(config.isSuperAdmin),
        isUserRole: Boolean(config.isUserRole),
        roleName: config.roleName || '',
        search: '',
        saving: false,

        get isDirty() {
            if (this.isSuperAdmin) return false;
            if (this.selected.length !== this.original.length) return true;
            const originalSet = new Set(this.original);
            return this.selected.some(p => !originalSet.has(p));
        },

        hasPerm(name) {
            return this.selected.includes(name);
        },

        togglePerm(name) {
            if (this.isSuperAdmin) return;
            if (this.isUserRole && name.startsWith('signature.')) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Akses Ditolak',
                        text: 'Sesuai kebijakan keamanan, role USER tidak diperbolehkan memiliki hak penandatanganan dokumen (TTD).'
                    });
                }
                return;
            }
            const idx = this.selected.indexOf(name);
            if (idx > -1) {
                this.selected.splice(idx, 1);
            } else {
                this.selected.push(name);
            }
        },

        selectAllInGroup(perms) {
            if (this.isSuperAdmin || !Array.isArray(perms)) return;
            perms.forEach(p => {
                if (this.isUserRole && p.startsWith('signature.')) return;
                if (!this.selected.includes(p)) {
                    this.selected.push(p);
                }
            });
        },

        deselectAllInGroup(perms) {
            if (this.isSuperAdmin || !Array.isArray(perms)) return;
            this.selected = this.selected.filter(p => !perms.includes(p));
        },

        countInGroup(perms) {
            if (!Array.isArray(perms)) return 0;
            return perms.filter(p => this.selected.includes(p)).length;
        },

        isItemVisible(name, label) {
            if (!this.search || !this.search.trim()) return true;
            const q = this.search.toLowerCase().trim();
            return name.toLowerCase().includes(q) || (label && label.toLowerCase().includes(q));
        },

        isGroupVisible(items) {
            if (!this.search || !this.search.trim()) return true;
            if (!Array.isArray(items)) return true;
            return items.some(item => this.isItemVisible(item.name, item.label));
        },

        discard() {
            this.selected = [...this.original];
            this.saving = false;
            if (typeof window.Livewire !== 'undefined' && typeof this.$wire !== 'undefined') {
                this.$wire.dispatch('toastMagic', {
                    status: 'info',
                    title: 'Dibatalkan',
                    message: 'Perubahan izin telah dikembalikan ke kondisi awal.'
                });
            } else if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: 'Dibatalkan',
                    text: 'Perubahan izin telah dikembalikan ke kondisi awal.',
                    timer: 2000,
                    showConfirmButton: false
                });
            }
        },

        save() {
            if (this.isSuperAdmin || this.saving) return;

            const count = this.selected.length;
            const role = this.roleName || 'Role ini';

            const i18n = (typeof window !== 'undefined' && window.__i18n) ? window.__i18n : {};
            const confirmText = (i18n.save_iam_confirm_text || 'Apakah Anda yakin ingin menyimpan perubahan konfigurasi hak akses untuk peran :role?').replace(':role', role);

            if (typeof Swal !== 'undefined') {
                const isSwal10Plus = typeof Swal.version === 'string' && !Swal.version.startsWith('9.');
                const closeProp = isSwal10Plus ? 'didClose' : 'onClose';

                const swalConfig = {
                    title: i18n.save_iam_confirm_title || 'Simpan Konfigurasi Izin?',
                    html: `<div class="text-start fs-13px text-muted">
                        <p class="mb-2">${confirmText}</p>
                        <div class="alert alert-light border p-2 rounded-8 mb-0 fs-12px">
                            <span class="badge bg-primary rounded-pill me-1">${count}</span>
                        </div>
                    </div>`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: i18n.save_iam_confirm_btn || 'Ya, Simpan Konfigurasi',
                    cancelButtonText: i18n.cancel || 'Batal',
                    confirmButtonColor: '#4f46e5',
                    cancelButtonColor: '#64748b',
                    focusCancel: true,
                    reverseButtons: true
                };

                swalConfig[closeProp] = () => {
                    if (typeof window.purgeOrphanedBackdrops === 'function') {
                        window.purgeOrphanedBackdrops();
                    }
                };

                    Swal.fire(swalConfig).then((result) => {
                        if (result.isConfirmed) {
                            this._executeSave();
                        }
                    });
                } else if (window.toastMagic && typeof window.toastMagic.warning === 'function') {
                    window.toastMagic.warning('Konfirmasi Diperlukan', confirmText);
                }
        },

        _executeSave() {
            this.saving = true;
            if (typeof this.$wire !== 'undefined') {
                this.$wire.savePermissions(this.selected).then(() => {
                    this.saving = false;
                }).catch(() => {
                    this.saving = false;
                });
            }
        },

        onSaved(newPermissions) {
            this.original = Array.isArray(newPermissions) ? [...newPermissions] : [...this.selected];
            this.saving = false;
        }
    };
}

if (typeof window !== 'undefined') {
    window.iamAccessEditor = iamAccessEditor;
    if (window.Alpine) {
        window.Alpine.data('iamAccessEditor', iamAccessEditor);
    } else {
        document.addEventListener('alpine:init', () => {
            window.Alpine.data('iamAccessEditor', iamAccessEditor);
        });
    }
}

