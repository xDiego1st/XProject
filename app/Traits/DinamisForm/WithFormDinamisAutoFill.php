<?php

namespace App\Traits\DinamisForm;

use App\Services\DinamisForm\DynamicFormAutoFillService;
use Illuminate\Support\Str;

trait WithFormDinamisAutoFill
{
    /**
     * Mengisi satu seksi spesifik dengan data dummy (Local Dev Only)
     */
    public function autoFillSection(string $sectionSlug): void
    {
        if (! DynamicFormAutoFillService::isAllowed()) {
            return;
        }

        $faker = DynamicFormAutoFillService::getFaker();
        $locked = method_exists($this, 'lockedFields')
            ? array_values(array_unique(array_merge(
                $this->lockedFields('disable') ?? [],
                $this->lockedFields('force_from_creator') ?? [],
                $this->lockedFields('unset_payload') ?? []
            )))
            : [];

        [$fields, $details] = $this->resolveSchemaFieldsAndDetails();

        if (! empty($fields)) {
            foreach ($fields as $secName => $secData) {
                if (Str::snake((string) $secName) === $sectionSlug || Str::slug((string) $secName, '_') === $sectionSlug || $secName === $sectionSlug) {
                    $this->formdata = DynamicFormAutoFillService::fillSection(
                        $secName,
                        $secData,
                        $details,
                        $this->formdata ?? [],
                        $faker,
                        $locked
                    );
                    break;
                }
            }
        } elseif (isset($this->selectedServiceSchema) && is_array($this->selectedServiceSchema)) {
            $this->autoFillBooking(false);

            return;
        }

        $this->afterAutoFillDispatches("Seksi {$sectionSlug} berhasil diisi data dummy.");
    }

    /**
     * Mengisi seluruh seksi di formulir sekaligus (All Sections)
     */
    public function autoFillAll(bool $andSubmit = false): void
    {
        if (! DynamicFormAutoFillService::isAllowed()) {
            return;
        }

        $faker = DynamicFormAutoFillService::getFaker();
        $locked = method_exists($this, 'lockedFields')
            ? array_values(array_unique(array_merge(
                $this->lockedFields('disable') ?? [],
                $this->lockedFields('force_from_creator') ?? [],
                $this->lockedFields('unset_payload') ?? []
            )))
            : [];

        [$fields, $details] = $this->resolveSchemaFieldsAndDetails();

        if (! empty($fields)) {
            $this->formdata = DynamicFormAutoFillService::fillAllSections(
                $fields,
                $details,
                $this->formdata ?? [],
                $faker,
                $locked
            );
        } elseif (isset($this->selectedServiceSchema) && is_array($this->selectedServiceSchema)) {
            $this->autoFillBooking($andSubmit);

            return;
        }

        $this->afterAutoFillDispatches('Seluruh formulir berhasil diisi data dummy.');

        if ($andSubmit) {
            $this->triggerFormSubmit();
        }
    }

    /**
     * Mengisi seluruh form dummy lalu langsung melakukan submit
     */
    public function autoFillAndSubmit(): void
    {
        $this->autoFillAll(true);
    }

    /**
     * Helper khusus pengisian dummy pada formulir Booking Layanan Publik
     */
    public function autoFillBooking(bool $submitImmediately = false): void
    {
        if (! DynamicFormAutoFillService::isAllowed()) {
            return;
        }

        // 0. Hook pra-pengisian bagi komponen
        if (method_exists($this, 'hookBeforeAutoFill')) {
            $this->hookBeforeAutoFill();
        }

        // 1. Auto-select category jika belum dipilih oleh tester
        if (empty($this->kategori_layanan) && ! empty($this->kategoriOptions) && method_exists($this, 'selectKategori')) {
            $firstCat = is_array($this->kategoriOptions) ? ($this->kategoriOptions[0] ?? null) : null;
            if ($firstCat) {
                $this->selectKategori($firstCat);
                $this->dispatch('kategori-selected', category: $firstCat);
            }
        }

        // 2. Auto-select jenis layanan jika belum dipilih oleh tester
        if (empty($this->jenis_layanan) && ! empty($this->services) && method_exists($this, 'selectJenisLayanan')) {
            $firstSvc = is_iterable($this->services) ? collect($this->services)->first() : null;
            $firstId = is_array($firstSvc) ? ($firstSvc['id'] ?? null) : ($firstSvc->id ?? null);
            if ($firstId) {
                $this->selectJenisLayanan($firstId);
                $this->dispatch('service-selected', id: (string) $firstId);
            }
        }

        // 3. Auto-select sub-layanan secara generik berdasarkan hierarki model atau resolver komponen
        if (! empty($this->hasSubServices) && empty($this->sub_jenis_layanan) && ! empty($this->subServices) && method_exists($this, 'selectSubService')) {
            $selectedSub = null;

            // A. Cek apakah komponen memiliki resolver preferensi sub-service
            if (method_exists($this, 'resolvePreferredSubService')) {
                $selectedSub = $this->resolvePreferredSubService($this->subServices);
            }

            // B. Fallback generik: Ambil item dengan is_default=true, atau item aktif pertama
            if (! $selectedSub) {
                $selectedSub = collect($this->subServices)->firstWhere('is_default', true)
                    ?? collect($this->subServices)->firstWhere('is_active', true)
                    ?? collect($this->subServices)->first();
            }

            $subId = is_array($selectedSub) ? ($selectedSub['id'] ?? null) : ($selectedSub->id ?? null);
            if ($subId) {
                $this->selectSubService($subId);
                $this->dispatch('subservice-selected', id: (string) $subId);
            }
        }

        $schema = $this->selectedServiceSchema ?? [];
        if (empty($schema)) {
            $this->dispatch('toastMagic', status: 'warning', title: 'Perhatian', message: 'Silakan pilih jenis layanan terlebih dahulu.');

            return;
        }

        $faker = DynamicFormAutoFillService::getFaker();
        $this->formdata = DynamicFormAutoFillService::fillPublicBooking($schema, $this->formdata ?? [], $faker);

        // 4. Hook pasca-pengisian (Memberikan kendali penuh pada komponen Livewire terkait aturan bisnis lokal)
        if (method_exists($this, 'hookAfterAutoFill')) {
            $this->hookAfterAutoFill();
        }

        // Auto-save draft jika komponen mendukung
        if (method_exists($this, 'updated')) {
            $this->updated('formdata');
        }

        $this->afterAutoFillDispatches('Formulir layanan berhasil diisi data dummy.');

        if ($submitImmediately) {
            $this->triggerFormSubmit();
        }
    }

    /**
     * Helper resolusi schema fields dan details dari berbagai konvensi komponen
     */
    protected function resolveSchemaFieldsAndDetails(): array
    {
        if (method_exists($this, 'getPreviewData')) {
            $preview = $this->getPreviewData();

            return [$preview['fields'] ?? [], $preview['details'] ?? []];
        }

        if (isset($this->fields) && is_array($this->fields) && ! empty($this->fields)) {
            return [$this->fields, $this->field_details ?? []];
        }

        if (method_exists($this, 'getFormSchema')) {
            $schema = $this->getFormSchema();

            return [$schema['fields'] ?? [], $schema['details'] ?? []];
        }

        if (isset($this->schema) && is_array($this->schema)) {
            return [$this->schema['fields'] ?? [], $this->schema['details'] ?? []];
        }

        return [[], []];
    }

    /**
     * Memicu method submit komponen secara otomatis
     */
    protected function triggerFormSubmit(): void
    {
        if (method_exists($this, 'submit')) {
            $this->submit();
        } elseif (method_exists($this, 'save')) {
            $this->save();
        } elseif (method_exists($this, 'simpan')) {
            $this->simpan();
        } elseif (method_exists($this, 'saveSchema')) {
            $this->saveSchema();
        }
    }

    /**
     * Generic state storage untuk inline action buttons pada seluruh form dinamis
     */
    public array $fieldActionStates = [];

    public array $fieldActionPreviews = [];

    public array $fieldActionErrors = [];

    // Generic Modal State untuk Hasil Lookup / Pengecekan
    public bool $showGenericLookupModal = false;

    public ?array $genericLookupModalData = null;

    public ?string $genericLookupTargetModel = null;

    public ?array $pendingLookupFillData = null;

    public ?string $pendingLookupCoords = null;

    public ?string $pendingLookupAddress = null;

    // Backward compatibility aliases
    public array $customerLookupStates = [];

    public array $customerPreviewData = [];

    public array $customerLookupErrors = [];

    public function openGenericLookupModal(?string $modelPath = null): void
    {
        if ($modelPath && ! empty($this->fieldActionPreviews[$modelPath])) {
            $this->genericLookupModalData = $this->fieldActionPreviews[$modelPath];
            $this->genericLookupTargetModel = $modelPath;
            $this->showGenericLookupModal = true;

            return;
        }

        if (! empty($this->genericLookupModalData)) {
            $this->showGenericLookupModal = true;
        }
    }

    public function closeGenericLookupModal(): void
    {
        $this->showGenericLookupModal = false;
    }

    /**
     * Terapkan data arsip pelanggan ke dalam formulir hanya jika dikonfirmasi pengguna
     */
    public function applyGenericLookupData(): void
    {
        $payload = $this->pendingLookupFillData ?? ($this->genericLookupModalData['fill_payload'] ?? null);
        $coords = $this->pendingLookupCoords ?? ($this->genericLookupModalData['coords'] ?? null);
        $address = $this->pendingLookupAddress ?? ($this->genericLookupModalData['address'] ?? ($payload['alamat_jalan'] ?? null));

        if (! empty($payload) && is_array($payload)) {
            $this->autoFillFields($payload);
        }

        if (! empty($coords)) {
            $this->dispatch('map-picker:set-coords', coords: $coords, address: $address, skipReverse: true);
        } elseif (! empty($address)) {
            $this->dispatch('map-picker:set-address', address: $address);
        }

        $this->showGenericLookupModal = false;

        $name = $payload['nama_sesuai_ktp'] ?? ($payload['nama'] ?? 'Pelanggan');
        $this->dispatch('toastMagic', status: 'success', title: 'Data Diterapkan', message: "Data arsip pelanggan ({$name}) berhasil diterapkan ke formulir.");
    }

    /**
     * Generic handler untuk inline lookup field (Dapat menangani customer, user, arsip, voucher, nik, dll.)
     */
    public function checkFieldLookup(string $modelPath, ?string $handler = null): void
    {
        $cleanPath = str_starts_with($modelPath, 'formdata.') ? substr($modelPath, 9) : $modelPath;
        $rawValue = trim((string) data_get($this->formdata, $cleanPath));

        if (empty($rawValue)) {
            $this->setFieldActionResult($modelPath, 'invalid', null, 'Silakan isi nilai pada field ini terlebih dahulu.');

            return;
        }

        // 1. Dukung handler method kustom di component (misal: lookupNik, lookupNpwp, lookupVoucher, dll.)
        if ($handler) {
            $customMethod = 'lookup'.Str::studly($handler);
            if (method_exists($this, $customMethod)) {
                $this->{$customMethod}($modelPath, $rawValue);

                return;
            }
        }

        // 2. Dukung generic resolver jika component mendefinisikan resolveFieldLookup()
        if (method_exists($this, 'resolveFieldLookup')) {
            $handled = $this->resolveFieldLookup($modelPath, $rawValue, $handler);
            if ($handled) {
                return;
            }
        }

        // 3. Fallback jika lookup handler lain belum didaftarkan
        $this->setFieldActionResult($modelPath, 'invalid', null, "Handler pengecekan '{$handler}' belum dikonfigurasi.");
    }

    /**
     * Helper untuk menetapkan hasil lookup secara generic dan memicu modal & toast feedback
     */
    public function setFieldActionResult(string $modelPath, string $state, ?array $preview = null, ?string $errorMessage = null): void
    {
        $this->fieldActionStates[$modelPath] = $state;
        $this->fieldActionPreviews[$modelPath] = $preview;
        $this->fieldActionErrors[$modelPath] = $errorMessage;

        // Backward compatibility sync
        $this->customerLookupStates[$modelPath] = $state;
        $this->customerPreviewData[$modelPath] = $preview;
        $this->customerLookupErrors[$modelPath] = $errorMessage;

        if ($state === 'valid' && $preview) {
            $this->genericLookupModalData = $preview;
            $this->genericLookupTargetModel = $modelPath;
            $this->showGenericLookupModal = true;

            $this->dispatch('toastMagic',
                status: 'success',
                title: $preview['title'] ?? 'Data Valid',
                message: $preview['notice'] ?? 'Data berhasil disinkronkan ke formulir.');
        } elseif ($state === 'invalid' && $errorMessage) {
            $this->showGenericLookupModal = false;
            $this->dispatch('toastMagic',
                status: 'error',
                title: 'Pengecekan Gagal',
                message: $errorMessage);
        }
    }

    /**
     * Pengecekan data lookup generik
     */
    protected function performCustomerLookup(string $modelPath, string $identifier): void
    {
        $this->setFieldActionResult($modelPath, 'invalid', null, "Data '{$identifier}' tidak ditemukan dalam pangkalan data.");
    }

    public function checkCustomerLookup(string $modelPath): void
    {
        $this->checkFieldLookup($modelPath, 'customer');
    }

    /**
     * Mengisi data ke dalam formdata secara reaktif baik mode flat maupun nested (Generic)
     */
    public function autoFillFields(array $dataMap): void
    {
        if (! isset($this->formdata) || ! is_array($this->formdata)) {
            $this->formdata = [];
        }

        foreach ($dataMap as $targetKey => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            // 1. Set langsung pada root formdata (misal: booking publik)
            $this->formdata[$targetKey] = $value;

            // 2. Jika terdapat nested sections di formdata, perbarui juga di section terkait
            foreach ($this->formdata as $secKey => $secVal) {
                if (is_array($secVal)) {
                    if (array_key_exists($targetKey, $secVal)) {
                        $this->formdata[$secKey][$targetKey] = $value;
                    }
                    foreach ($secVal as $subKey => $subVal) {
                        if (is_array($subVal) && array_key_exists($targetKey, $subVal)) {
                            $this->formdata[$secKey][$subKey][$targetKey] = $value;
                        }
                    }
                }
            }
        }

        if (method_exists($this, 'updated')) {
            $this->updated('formdata');
        }

        if (! empty($dataMap['alamat_jalan'])) {
            $this->dispatch('map-picker:set-address', address: $dataMap['alamat_jalan']);
        }

        $this->dispatch('select2:sync-values');
        $this->dispatch('reinitSelect2');
        $this->dispatch('refreshDynamicSelectbox2');
        $this->dispatch('refreshMapPicker');
    }

    /**
     * Backward-compatible alias untuk autoFillFields
     */
    protected function autoFillFromCustomerRecord(array $dataMap): void
    {
        $this->autoFillFields($dataMap);
    }

    /**
     * Dispatch event Livewire & Alpine untuk sinkronisasi nilai di browser
     */
    protected function afterAutoFillDispatches(string $successMessage): void
    {
        $this->syncAllDependentSelects();
        $this->dispatch('select2:sync-values');
        $this->dispatch('reinitSelect2');
        $this->dispatch('refreshDynamicSelectbox2');
        $this->dispatch('refreshMapPicker');
        $this->dispatch('toastMagic', status: 'success', title: 'Auto-Fill Local Dev', message: $successMessage);
    }

    /**
     * Sinkronisasi seluruh dropdown dependent Select2 di browser pasca auto-fill
     */
    public function syncAllDependentSelects(): void
    {
        [$fields, $details] = method_exists($this, 'resolveSchemaFieldsAndDetails')
            ? $this->resolveSchemaFieldsAndDetails()
            : [[], $this->field_details ?? []];

        if (empty($details) && isset($this->field_details) && is_array($this->field_details)) {
            $details = $this->field_details;
        }

        $allFields = method_exists($this, 'flattenFieldDetails')
            ? $this->flattenFieldDetails($details)
            : $details;

        foreach ($allFields as $fieldKey => $fieldConfig) {
            $type = $fieldConfig['type'] ?? '';
            $dependsOn = $fieldConfig['depends_on'] ?? null;
            if (! in_array($type, ['select', 'select2'], true) || empty($dependsOn)) {
                continue;
            }

            $options = $fieldConfig['data_select'] ?? ($fieldConfig['options'] ?? []);
            if (empty($options) || ! is_array($options)) {
                continue;
            }

            $sectionKey = $fieldConfig['section_key'] ?? '';

            // Cek apakah seksi merupakan repeatable section
            $sectionData = $sectionKey && isset($fields[$sectionKey])
                ? $fields[$sectionKey]
                : (collect($fields)->first(fn ($v, $k) => Str::snake((string) $k) === $sectionKey || Str::slug((string) $k, '_') === $sectionKey));

            $isRepeatable = is_array($sectionData) && ! empty($sectionData['repeatable']);

            if ($isRepeatable) {
                $rows = data_get($this->formdata, $sectionKey, []);
                if (is_array($rows)) {
                    foreach ($rows as $idx => $row) {
                        $parentVal = $this->resolveParentValueForDependentField($dependsOn, $sectionKey, $idx);
                        $matchedOptions = $this->resolveDependentFieldOptions($options, $parentVal);
                        $modelPath = "formdata.{$sectionKey}.{$idx}.{$fieldKey}";
                        $selectedVal = data_get($this->formdata, "{$sectionKey}.{$idx}.{$fieldKey}");

                        $this->dispatch('refreshDynamicSelectbox2',
                            model: $modelPath,
                            options: $matchedOptions,
                            selectedValue: $selectedVal
                        );
                    }
                }
            } else {
                $parentVal = $this->resolveParentValueForDependentField($dependsOn, $sectionKey);
                $matchedOptions = $this->resolveDependentFieldOptions($options, $parentVal);
                $modelPath = $sectionKey ? "formdata.{$sectionKey}.{$fieldKey}" : "formdata.{$fieldKey}";
                $selectedVal = data_get($this->formdata, $sectionKey ? "{$sectionKey}.{$fieldKey}" : $fieldKey);

                $this->dispatch('refreshDynamicSelectbox2',
                    model: $modelPath,
                    options: $matchedOptions,
                    selectedValue: $selectedVal
                );
            }
        }
    }

    /**
     * Resolusi nilai field parent untuk dependent select
     */
    protected function resolveParentValueForDependentField(string $dependsOn, string $sectionKey = '', ?int $rowIndex = null): mixed
    {
        if ($rowIndex !== null && $sectionKey !== '') {
            $parts = explode('.', $dependsOn);
            $parentField = end($parts);
            $val = data_get($this->formdata, "{$sectionKey}.{$rowIndex}.{$parentField}");
            if ($val !== null) {
                return $val;
            }
        }

        $val = data_get($this->formdata, $dependsOn);
        if ($val !== null) {
            return $val;
        }

        if ($sectionKey !== '') {
            $parts = explode('.', $dependsOn);
            $parentField = end($parts);
            $val = data_get($this->formdata, "{$sectionKey}.{$parentField}");
            if ($val !== null) {
                return $val;
            }
        }

        return data_get($this, $dependsOn);
    }

    /**
     * Format opsi yang sesuai dengan nilai parent ke struktur [{value, label}]
     */
    protected function resolveDependentFieldOptions(array $rawOptions, mixed $parentValue): array
    {
        if (empty($parentValue) || ! isset($rawOptions[$parentValue]) || ! is_array($rawOptions[$parentValue])) {
            return [];
        }

        $formatted = [];
        foreach ($rawOptions[$parentValue] as $opt) {
            if (is_array($opt)) {
                $formatted[] = [
                    'value' => $opt['value'] ?? $opt['id'] ?? $opt['label'] ?? '',
                    'label' => $opt['label'] ?? $opt['name'] ?? $opt['value'] ?? '',
                ];
            } else {
                $formatted[] = [
                    'value' => (string) $opt,
                    'label' => (string) $opt,
                ];
            }
        }

        return $formatted;
    }
}
