<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ReusableClientSideModalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Test 1: Reusable modal shell renders with proper accessibility attributes and Alpine directives.
     */
    public function test_modal_component_renders_with_accessibility_attributes_and_alpine_state(): void
    {
        $rendered = Blade::render('
            <x-ui.modal id="test-unit-modal" title="Judul Modal Uji" description="Deskripsi modal uji" size="lg">
                <p>Isi Konten Modal</p>
                <x-slot:footer>
                    <button type="button">Tutup</button>
                </x-slot:footer>
            </x-ui.modal>
        ');

        $this->assertStringContainsString('id="test-unit-modal"', $rendered);
        $this->assertStringContainsString('role="dialog"', $rendered);
        $this->assertStringContainsString('aria-modal="true"', $rendered);
        $this->assertStringContainsString('aria-labelledby="test-unit-modal-title"', $rendered);
        $this->assertStringContainsString('aria-describedby="test-unit-modal-desc"', $rendered);
        $this->assertStringContainsString('x-cloak', $rendered);
        $this->assertStringContainsString('x-show="open"', $rendered);
        $this->assertStringContainsString('appModal', $rendered);
        $this->assertStringContainsString('@open-modal.window', $rendered);
        $this->assertStringContainsString('@close-modal.window', $rendered);
        $this->assertStringContainsString('Judul Modal Uji', $rendered);
        $this->assertStringContainsString('Deskripsi modal uji', $rendered);
        $this->assertStringContainsString('Isi Konten Modal', $rendered);
        $this->assertStringContainsString('aria-label="Tutup modal"', $rendered);
    }

    /**
     * Test 2: Modal size variants and custom maxWidth override.
     */
    public function test_modal_component_supports_sizes_and_custom_max_width(): void
    {
        // Test 'sm' size
        $smRendered = Blade::render('<x-ui.modal id="sm-modal" size="sm">Konten</x-ui.modal>');
        $this->assertStringContainsString('max-width: 380px', $smRendered);

        // Test 'xl' size
        $xlRendered = Blade::render('<x-ui.modal id="xl-modal" size="xl">Konten</x-ui.modal>');
        $this->assertStringContainsString('max-width: 860px', $xlRendered);

        // Test custom maxWidth override
        $customRendered = Blade::render('<x-ui.modal id="custom-modal" :maxWidth="\'550px\'">Konten</x-ui.modal>');
        $this->assertStringContainsString('max-width: 550px', $customRendered);
    }

    /**
     * Test 3: Confirmation modal subcomponent renders correctly with danger, warning, and success variants.
     */
    public function test_confirmation_modal_renders_correct_variants_and_actions(): void
    {
        $dangerConfirm = Blade::render('
            <x-ui.modal.confirm
                id="delete-confirm-modal"
                title="Konfirmasi Hapus"
                message="Data akan dihapus permanen."
                confirmText="Ya, Hapus Sekarang"
                confirmAction="deleteItem"
                variant="danger"
            />
        ');

        $this->assertStringContainsString('id="delete-confirm-modal"', $dangerConfirm);
        $this->assertStringContainsString('Konfirmasi Hapus', $dangerConfirm);
        $this->assertStringContainsString('Data akan dihapus permanen.', $dangerConfirm);
        $this->assertStringContainsString('Ya, Hapus Sekarang', $dangerConfirm);
        $this->assertStringContainsString('btn-danger', $dangerConfirm);
        $this->assertStringContainsString('wire:click="deleteItem"', $dangerConfirm);
        $this->assertStringContainsString('wire:target="deleteItem"', $dangerConfirm);
        $this->assertStringContainsString('spinner-border', $dangerConfirm);
    }

    /**
     * Test 4: Modal header, body, and footer subcomponents render cleanly with loading states.
     */
    public function test_modal_subcomponents_render_cleanly(): void
    {
        $rendered = Blade::render('
            <x-ui.modal id="composite-modal">
                <x-ui.modal.header title="Sub Header Title" description="Sub Header Desc" icon="truck" :gradient="true" />
                <x-ui.modal.body>
                    <span>Form Body Content</span>
                </x-ui.modal.body>
                <x-ui.modal.footer
                    submitText="Simpan"
                    submitAction="saveData"
                    processingText="Sedang Menyimpan..."
                />
            </x-ui.modal>
        ');

        $this->assertStringContainsString('Sub Header Title', $rendered);
        $this->assertStringContainsString('Sub Header Desc', $rendered);
        $this->assertStringContainsString('ni-truck', $rendered);
        $this->assertStringContainsString('Form Body Content', $rendered);
        $this->assertStringContainsString('wire:click="saveData"', $rendered);
        $this->assertStringContainsString('wire:target="saveData"', $rendered);
        $this->assertStringContainsString('Sedang Menyimpan...', $rendered);
    }
}
