
// Fungsi untuk toggle dark mode
function toggleDarkMode() {
    var darkMode = document.body.classList.toggle("dark-mode");
    // Simpan status dark mode dalam session
    sessionStorage.setItem("darkMode", darkMode ? "on" : "off");
    // Muat ulang halaman
    location.reload();
}

// Set dark mode saat halaman dimuat berdasarkan session
window.onload = function () {
    var darkMode = sessionStorage.getItem("darkMode");
    if (darkMode === "on") {
        document.body.classList.add("dark-mode");
    }
};

function isNumberKey(evt) {
    var charCode = evt.which ? evt.which : evt.keyCode;
    if (charCode > 31 && (charCode < 48 || charCode > 57)) return false;
    return true;
}

function formatPhoneNumber(input) {
    let phoneNumber = input.value.replace(/\D/g, ""); // Menghapus karakter selain angka

    // Pisahkan nomor menjadi grup setiap 4 digit dan tambahkan "-"
    let formattedNumber = phoneNumber.match(/.{1,4}/g).join("-");

    // Setel nilai input dengan nomor yang telah diformat
    input.value = formattedNumber;
}

window.addEventListener("swal:alert", (event) => {
    const text = event.detail.text ?? "";

    const isSwal10Plus = typeof Swal !== 'undefined' && Swal.version && !Swal.version.startsWith('9.');
    const closeProp = isSwal10Plus ? 'didClose' : 'onClose';

    const swalOptions = {
        position: event.detail.position,
        title: event.detail.title,
        html: `<div style="white-space:pre-line">${escapeHtml(text)}</div>`,
        icon: event.detail.icon,
        showConfirmButton: event.detail.showConfirmButton ?? false,
        showCancelButton: event.detail.showCancelButton ?? false,
        cancelButtonText: event.detail.cancelButtonText ?? "No",
        confirmButtonText: event.detail.confirmButtonText ?? "Yes",
        timer: event.detail.timer ?? null,
        timerProgressBar: true,
        scrollbarPadding: false,
        heightAuto: false,
        didClose: () => {
            if (typeof window.purgeOrphanedBackdrops === "function") {
                window.purgeOrphanedBackdrops();
            }
        }
    };
    swalOptions[closeProp] = () => {
        if (typeof window.purgeOrphanedBackdrops === "function") {
            window.purgeOrphanedBackdrops();
        } else {
            document.body.classList.remove("swal2-shown", "swal2-height-auto");
            document.body.style.removeProperty("overflow");
            document.body.style.overflow = "";
            if (document.documentElement) {
                document.documentElement.classList.remove("swal2-shown", "swal2-height-auto");
                document.documentElement.style.removeProperty("overflow");
                document.documentElement.style.overflow = "";
            }
        }
    };

    Swal.fire(swalOptions).then((result) => {
        if (result.value) {
            if (event.detail.emitEvent && event.detail.data) {
                Livewire.dispatch(event.detail.emitEvent, { data: event.detail.data });
            } else if (event.detail.emitEvent) {
                Livewire.dispatch(event.detail.emitEvent);
            }
        }
        if (typeof window.purgeOrphanedBackdrops === "function") {
            window.purgeOrphanedBackdrops();
        }
    });
});

window.addEventListener("swal:confirm", (event) => {
    const detail = (event.detail && typeof event.detail === 'object' && event.detail.config) 
        ? event.detail 
        : (Array.isArray(event.detail) ? event.detail[0] : (event.detail || {}));
    
    const config = detail.config || {};
    const method = detail.method || '';
    const params = Array.isArray(detail.params) ? detail.params : [];
    const componentId = detail.componentId;

    if (typeof Swal === 'undefined') {
        if (confirm(config.text || config.title || 'Apakah Anda yakin?')) {
            const comp = componentId && window.Livewire ? window.Livewire.find(componentId) : null;
            if (comp && typeof comp.call === 'function') {
                comp.call(method, ...params);
            }
        }
        return;
    }

    const swalConfig = Object.assign({}, config);
    const isSwal10Plus = typeof Swal !== 'undefined' && Swal.version && !Swal.version.startsWith('9.');
    const closeProp = isSwal10Plus ? 'didClose' : 'onClose';

    swalConfig[closeProp] = () => {
        if (typeof window.purgeOrphanedBackdrops === "function") {
            window.purgeOrphanedBackdrops();
        }
    };

    Swal.fire(swalConfig).then((res) => {
        if (res.isConfirmed) {
            const comp = componentId && window.Livewire ? window.Livewire.find(componentId) : null;
            if (comp && typeof comp.call === 'function') {
                comp.call(method, ...params);
            } else if (window.Livewire && typeof window.Livewire.dispatch === 'function') {
                window.Livewire.dispatch(method, ...params);
            }
        }
    });
});

window.addEventListener("swal:confirmWithPassword", (event) => {
    const detail = (event.detail && typeof event.detail === 'object' && event.detail.config) 
        ? event.detail 
        : (Array.isArray(event.detail) ? event.detail[0] : (event.detail || {}));
    
    const baseConfig = detail.config || {};
    const method = detail.method || '';
    const params = Array.isArray(detail.params) ? detail.params : [];
    const componentId = detail.componentId;

    const isSwal10Plus = typeof Swal !== 'undefined' && Swal.version && !Swal.version.startsWith('9.');
    const closeProp = isSwal10Plus ? 'didClose' : 'onClose';

    const config = Object.assign({}, baseConfig, {
        preConfirm: function(password) {
            if (!password) {
                Swal.showValidationMessage('Kata sandi tidak boleh kosong');
                return false;
            }
            return password;
        }
    });
    config[closeProp] = () => {
        if (typeof window.purgeOrphanedBackdrops === "function") {
            window.purgeOrphanedBackdrops();
        }
    };

    Swal.fire(config).then((res) => {
        if (res.isConfirmed && res.value) {
            const comp = componentId && window.Livewire ? window.Livewire.find(componentId) : null;
            if (comp && typeof comp.call === 'function') {
                comp.call('verifyPasswordAndCall', res.value, method, params);
            }
        }
    });
});

// Utility kecil agar aman dari HTML injection
function escapeHtml(s) {
    return String(s)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}


window.addEventListener("alert:message", (event) => {
    toastr.clear();
    // Tampilkan toast dengan judul dan pesan yang diberikan
    NioApp.Toast(
        `<h5>${event.detail.title}</h5><p>${event.detail.message}</p>`,
        event.detail.type
    );
});

window.addEventListener("resetSelect", (event) => {
    // Hanya reset select box aksi massal, jangan reset dropdown filter/pilihan lain
    $(".bulk-select-wrap select.js-select2, select[id*='selectBulkAction']").val(null).trigger("change.select2");
});

window.addEventListener("refreshDynamicSelectbox", (event) => {
    const { options, selectboxId, textContent, selectedValue } = event.detail;

    const select = document.getElementById(selectboxId);
    if (!select) return;

    // rebuild option
    select.innerHTML = "";

    const ph = document.createElement("option");
    ph.value = "";
    ph.textContent = "Select Option";
    select.appendChild(ph);

    options.forEach((row) => {
        const opt = document.createElement("option");
        opt.value = String(row.id);
        opt.textContent = row[textContent];
        select.appendChild(opt);
    });

    // set selected value
    select.value = (selectedValue !== null && selectedValue !== "") ? String(selectedValue) : "";

    // refresh select2 UI
    $(select).trigger("change.select2");
});

window.addEventListener("reinitSelect2", () => {
    // Hapus instance Select2 sebelumnya jika ada (kecuali selectBulkAction yang dikelola oleh Alpine lokal)
    $('select.js-select2.select2-hidden-accessible').not("[id*='selectBulkAction']").select2('destroy');

    // Inisialisasi ulang semua select2 dengan class js-select2
    $('select.js-select2').not("[id*='selectBulkAction']").each(function () {
        let $this = $(this);
        let parentModal = $this.closest('.modal');
        let config = { allowClear: true };

        if (parentModal.length) {
            config.dropdownParent = parentModal;
        }

        $this.select2(config);
    });
});

// Fix Bootstrap modal stealing focus from Select2 and other inputs
$(document).ready(function () {
    if ($.fn.modal && $.fn.modal.Constructor) {
        $.fn.modal.Constructor.prototype.enforceFocus = function () { };
    }
});


// Fungsi dinamis untuk set value select (single/multiple) ke property Livewire
function setSelectBox(selectId, livewireModel, defer = true) {
    let selectBox = document.getElementById(selectId);
    if (!selectBox) return false;
    let userInput;

    if (selectBox.multiple) {
        // Ambil semua value yang terseleksi dalam bentuk array
        userInput = Array.from(selectBox.selectedOptions).map(option => option.value);
    } else {
        // Ambil single value
        userInput = (selectBox.selectedIndex >= 0 && selectBox.options[selectBox.selectedIndex])
            ? selectBox.options[selectBox.selectedIndex].value
            : selectBox.value;
    }

    // Cari komponen Livewire terdekat
    let wireRoot = selectBox.closest('[wire\\:id]');
    if (!wireRoot || typeof Livewire === 'undefined') return false;
    let component = Livewire.find(wireRoot.getAttribute('wire:id'));
    if (!component) return false;

    // Set property ke Livewire (bulkAction selalu live agar tombol Terapkan langsung aktif)
    let isLive = (livewireModel === 'bulkAction') ? true : ((defer === false) ? true : Boolean(defer));
    component.set(livewireModel, userInput, isLive);

    return true;
}

// Delegated CSP-safe handler for Select2 / select boxes using data-csp-selectbox-model
if (typeof window !== 'undefined' && !window.__cspSelectBoxDelegatedBound) {
    window.__cspSelectBoxDelegatedBound = true;

    const handleCspSelectBoxChange = function (el) {
        if (!el || !el.getAttribute) return;
        const model = el.getAttribute('data-csp-selectbox-model');
        if (!model) return;

        // Avoid double-firing within the same tick when both jQuery & native change fire
        const now = Date.now();
        if (el.__cspLastSelectSync && (now - el.__cspLastSelectSync) < 25) {
            return;
        }
        el.__cspLastSelectSync = now;

        const selectId = el.getAttribute('data-csp-selectbox-id') || el.id;
        const deferAttr = el.getAttribute('data-csp-selectbox-defer');
        const defer = deferAttr === 'false' ? false : true;
        if (selectId) {
            setSelectBox(selectId, model, defer);
        }
    };

    if (typeof jQuery !== 'undefined') {
        jQuery(document).on('change', 'select[data-csp-selectbox-model]', function () {
            handleCspSelectBoxChange(this);
        });
    }

    document.addEventListener('change', function (event) {
        const target = event.target;
        if (target && target.matches && target.matches('select[data-csp-selectbox-model]')) {
            handleCspSelectBoxChange(target);
        }
    });
}

// Global CSP-safe tableToolbarSearch registration for deferred ($readyToLoad) Livewire pages
(function () {
    if (typeof window === 'undefined') return;
    if (typeof window.tableToolbarSearch !== 'function') {
        window.tableToolbarSearch = function (wire, modelName, initialShow) {
            return {
                showSearch: Boolean(initialShow),
                toggleSearch() {
                    this.showSearch = !this.showSearch;
                    if (this.showSearch) {
                        this.$nextTick(() => {
                            if (this.$refs.tableSearchInput) {
                                this.$refs.tableSearchInput.focus();
                            }
                        });
                    }
                },
                clearAndCloseSearch() {
                    this.showSearch = false;
                    if (wire && typeof wire.set === 'function' && modelName) {
                        wire.set(modelName, '');
                    }
                }
            };
        };
    }
    const registerToolbar = function () {
        if (window.Alpine && typeof window.Alpine.data === 'function') {
            window.Alpine.data('tableToolbarSearch', window.tableToolbarSearch);
        }
    };
    registerToolbar();
    document.addEventListener('alpine:init', registerToolbar);
})();

window.addEventListener("selectOption", (customEvent) => {
    const selectId = customEvent.detail.selectId;
    const selectedValue = customEvent.detail.selectedValue;

    const selectElement = document.getElementById(selectId);
    if (selectElement) {
        selectElement.value = selectedValue;
        //     // Memicu peristiwa change pada elemen select
        const changeEvent = new Event("change", { bubbles: true });
        selectElement.dispatchEvent(changeEvent);
    } else {
        alert("Elemen dengan ID tersebut tidak ditemukan.");
    }
});

window.addEventListener("clearFileInputs", function () {
    let fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach((input) => {
        input.value = "";
    });
});

window.addEventListener("focus-accordion-item", function (event) {
    const itemId = event.detail.itemId;
    focusAccordionItem(itemId);
});

function focusAccordionItem(accordionItemId) {
    var accordionItem = document.getElementById(accordionItemId);
    if (accordionItem) {
        // Hapus kelas focused dari elemen sebelumnya (jika ada)
        var focusedElements = document.querySelectorAll(".focused");
        focusedElements.forEach(function (element) {
            element.classList.remove("focused");
        });

        // Tambahkan kelas focused ke elemen yang difokuskan
        accordionItem.classList.add("focused");
        // Hapus kelas focused setelah 3 detik (3000 ms)
        setTimeout(function () {
            accordionItem.classList.remove("focused");
        }, 3000);
    }
}
window.addEventListener("open-modal", (event) => {
    const targetId = event.detail.targetId; // Mendapatkan id modal dari detail event
    const modalElement = document.getElementById(targetId); // Mendapatkan elemen modal berdasarkan id

    if (modalElement) {
        $(modalElement).modal("show"); // Menyembunyikan modal jika ditemukan
    }
});

window.addEventListener("close-modal", (event) => {
    const targetId = event.detail.targetId; // Mendapatkan id modal dari detail event
    const modalElement = document.getElementById(targetId); // Mendapatkan elemen modal berdasarkan id

    if (modalElement) {
        $(modalElement).modal("hide"); // Menyembunyikan modal jika ditemukan
    }
});

document.addEventListener('livewire:initialized', () => {
    const modalCache = {};
    const getModal = (id) => (modalCache[id] ??= new bootstrap.Modal(document.getElementById(id)));

    // terima ID modal dari Livewire
    Livewire.on('open-modal', (idOrObj) => {
        const id = typeof idOrObj === 'string' ? idOrObj : (idOrObj?.id ?? '');
        if (id) getModal(id).show();
    });

    Livewire.on('close-modal', (idOrObj) => {
        const id = typeof idOrObj === 'string' ? idOrObj : (idOrObj?.id ?? '');
        if (id) getModal(id).hide();
    });
});

$(document).ready(function () {
    // Tangkap event ketika suatu modal ditutup
    $("body").on("hidden.bs.modal", ".modal", function () {
        // Periksa apakah semua modals telah tertutup
        if ($(".modal:visible").length === 0) {
            // Memancarkan event Livewire ketika semua modals tertutup
            Livewire.dispatch("TriggerWhenClosedModals");
        }
    });
});

//memfungsikan select 2 di modals
$(document).ready(function () {
    // Fungsi untuk menginisialisasi select2 pada elemen di dalam modal
    function initializeSelect2(modal) {
        modal.find("select.js-select2").each(function () {
            const $el = $(this);

            // ⛔ JANGAN init ulang
            if ($el.hasClass("select2-hidden-accessible")) {
                return;
            }

            $el.select2({
                dropdownParent: modal,
                width: "100%",
            });
        });
    }


    // Inisialisasi select2 pada modal saat pertama kali dibuka
    $(".modal").on("shown.bs.modal", function () {
        var modal = $(this);
        initializeSelect2(modal);
    });
});

//memfungsikan select 2 di moda;----------------------------
window.addEventListener("open-tab", (event) => {
    window.open(event.detail.url, "_blank");
});

window.addEventListener("select2:sync-values", () => {
    document.querySelectorAll("select.js-select2").forEach((el) => {

        const livewireModel = el.getAttribute("data-key"); // formdata.xxx
        if (!livewireModel) return;

        // Cari komponen Livewire terdekat
        const componentEl = el.closest('[wire\\:id]');
        if (!componentEl) return;

        const component = Livewire.find(componentEl.getAttribute('wire:id'));
        if (!component) return;

        // Ambil value dari Livewire
        const value = component.get(livewireModel);

        // SET KE SELECT + SELECT2
        $(el)
            .val(value ?? null)
            .trigger('change.select2');
    });
});

// --------------------------------------------------------------------------
// Mobile Select2 Bottom Sheet Drawer (Filter-Panel Style)
// --------------------------------------------------------------------------
$(document).ready(function () {
    // Menyimpan elemen select aktif
    $(document).on('select2:open', 'select', function () {
        window.currentActiveSelect2 = $(this);
        injectSelect2MobileHeader();
    });

    // Fallback klik pada elemen select2 wrapper di mobile
    $(document).on('click', '.select2-selection', function () {
        if (window.innerWidth <= 767.98) {
            setTimeout(injectSelect2MobileHeader, 20);
            setTimeout(injectSelect2MobileHeader, 80);
        }
    });

    // Observer untuk mendeteksi kapan pun select2-container--open muncul di DOM
    if (typeof MutationObserver !== 'undefined') {
        const select2MobileObserver = new MutationObserver(function () {
            if (window.innerWidth <= 767.98) {
                const $openContainer = $('.select2-container--open:not(.select2)');
                if ($openContainer.length) {
                    injectSelect2MobileHeader($openContainer);
                }
            }
        });

        select2MobileObserver.observe(document.body, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['class']
        });
    }

    // Menutup Select2 saat user mengklik/menyentuh area backdrop yang blur di atas drawer
    $(document).on('pointerdown touchstart mousedown', function (e) {
        if (window.innerWidth > 767.98) return;
        const $openContainer = $('.select2-container--open:not(.select2)');
        if (!$openContainer.length) return;

        // Jika klik/sentuhan berada di luar dropdown sheet dan bukan pada pemicu select
        if (!$(e.target).closest('.select2-dropdown').length && !$(e.target).closest('.select2-selection').length) {
            e.preventDefault();
            e.stopPropagation();
            $('select.select2-hidden-accessible').select2('close');
        }
    });

    // Fungsi injeksi header persis seperti Filter Panel mobile
    function injectSelect2MobileHeader($openContainer) {
        if (window.innerWidth > 767.98) return;

        if (!$openContainer || !$openContainer.length) {
            $openContainer = $('.select2-container--open:not(.select2)');
        }
        if (!$openContainer.length) return;

        const $dropdown = $openContainer.find('.select2-dropdown');
        if (!$dropdown.length) return;

        // Jangan inject ganda jika header sudah terpasang
        if ($dropdown.find('.select2-mobile-header').length > 0) return;

        // Ambil elemen select terkait
        let $select = window.currentActiveSelect2;
        if (!$select || !$select.length || !$select.hasClass('select2-hidden-accessible')) {
            $select = $('select.select2-hidden-accessible').filter(function () {
                return $(this).data('select2') && $(this).data('select2').isOpen();
            });
        }

        // Tentukan Judul Drawer (Mirip Filter Panel)
        let title = '';
        if ($select && $select.length) {
            title = $select.attr('data-placeholder') || $select.attr('placeholder') || '';
            if (!title || title.trim() === '') {
                const label = $select.closest('.form-group, .mb-3, .form-control-wrap, .bulk-select-wrap').find('label').first().text().trim();
                title = label ? ('Pilih ' + label) : '';
            }
        }
        if (!title || title.trim() === '') {
            title = 'Pilih Opsi';
        }
        title = title.replace(/\.\.\.$/, ''); // Bersihkan elipsis agar rapi

        const headerHtml = `
            <div class="select2-mobile-header">
                <!-- Mobile Drag Pull Handle persis Filter Panel -->
                <div class="text-center pb-2 pt-1">
                    <span class="select2-mobile-drag-pill"></span>
                </div>

                <!-- Header Bar persis Filter Panel (Title Left, Actions Right) -->
                <div class="warga-filter-header d-flex align-items-center justify-content-between mb-0 pb-2 border-bottom">
                    <div class="warga-filter-header-title d-flex align-items-center gap-2">
                        <em class="icon ni ni-layers text-primary fs-5"></em>
                        <strong class="fs-15px text-dark">${title}</strong>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <button type="button" class="btn btn-xs btn-outline-light text-muted rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1 btn-select2-reset" title="Reset Pilihan">
                            <em class="icon ni ni-reload"></em>
                            <span>Reset</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-icon btn-outline-light text-muted rounded-circle shadow-none btn-close-filter d-inline-flex align-items-center justify-content-center"
                            style="width: 34px; height: 34px; min-width: 34px; min-height: 34px; padding: 0 !important; line-height: 1 !important;"
                            title="Tutup">
                            <em class="icon ni ni-cross" style="font-size: 18px; line-height: 1; margin: 0; display: block;"></em>
                        </button>
                    </div>
                </div>
            </div>
        `;

        $dropdown.prepend(headerHtml);

        // Event handler Tutup (Close Button persis Filter Panel)
        $dropdown.find('.btn-close-filter').on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $('select.select2-hidden-accessible').select2('close');
        });

        // Event handler Reset
        $dropdown.find('.btn-select2-reset').on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            if ($select && $select.length) {
                // Kosongkan nilai select
                $select.val('').trigger('change');
                $select.trigger('change.select2');

                // Eksekusi CSP-safe setSelectBox jika atribut data-csp-selectbox-model tersedia
                const cspSelectModel = $select.attr('data-csp-selectbox-model');
                if (cspSelectModel) {
                    const cspSelectId = $select.attr('data-csp-selectbox-id') || $select.attr('id');
                    const cspDefer = $select.attr('data-csp-selectbox-defer') === 'false' ? false : true;
                    if (cspSelectId) {
                        setSelectBox(cspSelectId, cspSelectModel, cspDefer);
                    }
                }

                // Sinkronkan ke model Livewire
                const livewireModel = $select.attr('wire:model') || $select.attr('data-key');
                if (livewireModel) {
                    const compEl = $select.closest('[wire\\:id]')[0];
                    if (compEl) {
                        const comp = Livewire.find(compEl.getAttribute('wire:id'));
                        if (comp) comp.set(livewireModel, '');
                    }
                }
            }

            $('select.select2-hidden-accessible').select2('close');
        });
    }
});

/**
 * =========================================================================
 * GLOBAL FIX: ANTI-TENGGELAM TABLE ACTION DROPDOWN
 * =========================================================================
 * Memastikan seluruh dropdown di dalam tabel / .nk-tb-list / .table-responsive:
 * 1. Menggunakan Popper strategy: 'fixed' dan boundary: 'viewport', sehingga
 *    dropdown TIDAK PERNAH terpotong / tenggelam oleh overflow container.
 * 2. Mengangkat z-index baris & kolom aktif (.dropdown-open-row / .dropdown-open-col).
 * 3. Mereposisi popper secara responsif saat container tabel di-scroll.
 */
(function () {
    function initBootstrapDropdownFixedStrategy() {
        if (typeof window === 'undefined' || !window.bootstrap || !window.bootstrap.Dropdown) {
            return;
        }

        const proto = window.bootstrap.Dropdown.prototype;
        if (proto._hasFixedTablePatch) {
            return;
        }
        proto._hasFixedTablePatch = true;

        const originalGetPopperConfig = proto._getPopperConfig;
        proto._getPopperConfig = function () {
            const config = originalGetPopperConfig.call(this);
            const el = this._element;

            // Cek apakah dropdown toggle atau menunya berada di dalam kontainer tabel
            const isInsideTable = el && (
                el.closest('.table-responsive') ||
                el.closest('.nk-tb-list') ||
                el.closest('.nk-tb-item') ||
                el.closest('.nk-tb-col') ||
                el.closest('table') ||
                el.closest('tr') ||
                el.closest('td') ||
                el.closest('.card-inner:has(> .nk-tb-list)') ||
                el.closest('.card-inner:has(> .table)')
            );

            if (isInsideTable) {
                const modifiers = Array.isArray(config.modifiers) ? [...config.modifiers] : [];

                // Pastikan preventOverflow menggunakan viewport boundary
                let foundPreventOverflow = false;
                for (let i = 0; i < modifiers.length; i++) {
                    if (modifiers[i].name === 'preventOverflow') {
                        foundPreventOverflow = true;
                        modifiers[i] = {
                            ...modifiers[i],
                            options: {
                                ...(modifiers[i].options || {}),
                                boundary: 'viewport',
                                altAxis: true,
                                tether: false,
                                padding: 8
                            }
                        };
                        break;
                    }
                }

                if (!foundPreventOverflow) {
                    modifiers.push({
                        name: 'preventOverflow',
                        options: {
                            boundary: 'viewport',
                            altAxis: true,
                            tether: false,
                            padding: 8
                        }
                    });
                }

                return {
                    ...config,
                    strategy: 'fixed',
                    modifiers: modifiers
                };
            }

            return config;
        };
    }

    // Inisialisasi awal
    initBootstrapDropdownFixedStrategy();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBootstrapDropdownFixedStrategy);
    }

    // Elevasi z-index baris & kolom tabel serta kartu saat dropdown dibuka
    document.addEventListener('show.bs.dropdown', function (event) {
        const toggle = event.target;
        const row = toggle.closest('.nk-tb-item, tr');
        if (row) {
            row.classList.add('dropdown-open-row');
        }
        const col = toggle.closest('.nk-tb-col, td');
        if (col) {
            col.classList.add('dropdown-open-col');
        }
        const card = toggle.closest('.card, .nk-block-head, .header-card');
        if (card) {
            card.classList.add('dropdown-open-card');
        }
    });

    // Kembalikan z-index saat dropdown ditutup
    document.addEventListener('hidden.bs.dropdown', function (event) {
        const toggle = event.target;
        const row = toggle.closest('.nk-tb-item, tr');
        if (row) {
            row.classList.remove('dropdown-open-row');
        }
        const col = toggle.closest('.nk-tb-col, td');
        if (col) {
            col.classList.remove('dropdown-open-col');
        }
        const card = toggle.closest('.card, .nk-block-head, .header-card');
        if (card) {
            card.classList.remove('dropdown-open-card');
        }
    });

    // Reposisi otomatis popper saat terjadi scroll di container tabel mana pun
    document.addEventListener('scroll', function () {
        const openToggle = document.querySelector('[data-bs-toggle="dropdown"].show, [data-bs-toggle="dropdown"][aria-expanded="true"]');
        if (openToggle && window.bootstrap && window.bootstrap.Dropdown) {
            const instance = window.bootstrap.Dropdown.getInstance(openToggle);
            if (instance && instance._popper) {
                instance._popper.update();
            }
        }
    }, true);
})();

