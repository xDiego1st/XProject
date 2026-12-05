<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Traits\WithSweetAlert;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class WithSweetAlertContractTest extends TestCase
{
    public function test_one_argument_alert_message_helpers_dispatch_toast_magic_with_localized_default_titles(): void
    {
        Livewire::test(WithSweetAlertDummyComponent::class)
            ->call('triggerOneArgSuccess', 'Data berhasil disimpan.')
            ->assertDispatched('toastMagic', status: 'success', title: __('common.alerts.success_title'), message: 'Data berhasil disimpan.')
            ->call('triggerOneArgError', 'Terjadi kesalahan.')
            ->assertDispatched('toastMagic', status: 'error', title: __('common.alerts.error_title'), message: 'Terjadi kesalahan.')
            ->call('triggerOneArgWarning', 'Periksa kembali input.')
            ->assertDispatched('toastMagic', status: 'warning', title: __('common.alerts.warning_title'), message: 'Periksa kembali input.')
            ->call('triggerOneArgInfo', 'Proses dijadwalkan.')
            ->assertDispatched('toastMagic', status: 'info', title: __('common.alerts.info_title'), message: 'Proses dijadwalkan.');
    }

    public function test_two_argument_alert_message_helpers_preserve_exact_custom_title_and_message(): void
    {
        Livewire::test(WithSweetAlertDummyComponent::class)
            ->call('triggerTwoArgSuccess', 'Status Disimpan', 'Tahapan SOP layanan berhasil diperbarui.')
            ->assertDispatched('toastMagic', status: 'success', title: 'Status Disimpan', message: 'Tahapan SOP layanan berhasil diperbarui.')
            ->call('triggerTwoArgError', 'Akses Ditolak', 'Formulir belum terhubung.')
            ->assertDispatched('toastMagic', status: 'error', title: 'Akses Ditolak', message: 'Formulir belum terhubung.')
            ->call('triggerTwoArgWarning', 'Peringatan Kuota', 'Sisa kapasitas tersisa 10%.')
            ->assertDispatched('toastMagic', status: 'warning', title: 'Peringatan Kuota', message: 'Sisa kapasitas tersisa 10%.')
            ->call('triggerTwoArgInfo', 'Informasi Sinkron', 'Memuat ulang data terbaru.')
            ->assertDispatched('toastMagic', status: 'info', title: 'Informasi Sinkron', message: 'Memuat ulang data terbaru.');
    }

    public function test_alert_event_continues_dispatching_swal_alert_contract(): void
    {
        Livewire::test(WithSweetAlertDummyComponent::class)
            ->call('triggerSwalAlertEvent')
            ->assertDispatched(
                'swal:alert',
                title: 'Hapus Item?',
                text: 'Tindakan ini akan menghapus data.',
                icon: 'warning',
                emitEvent: 'confirmedDelete',
                data: ['id' => 42]
            );
    }
}

class WithSweetAlertDummyComponent extends Component
{
    use WithSweetAlert;

    public function triggerOneArgSuccess(string $msg): void
    {
        $this->alertMessageSuccess($msg);
    }

    public function triggerTwoArgSuccess(string $title, string $msg): void
    {
        $this->alertMessageSuccess($title, $msg);
    }

    public function triggerOneArgError(string $msg): void
    {
        $this->alertMessageError($msg);
    }

    public function triggerTwoArgError(string $title, string $msg): void
    {
        $this->alertMessageError($title, $msg);
    }

    public function triggerOneArgWarning(string $msg): void
    {
        $this->alertMessageWarning($msg);
    }

    public function triggerTwoArgWarning(string $title, string $msg): void
    {
        $this->alertMessageWarning($title, $msg);
    }

    public function triggerOneArgInfo(string $msg): void
    {
        $this->alertMessageInfo($msg);
    }

    public function triggerTwoArgInfo(string $title, string $msg): void
    {
        $this->alertMessageInfo($title, $msg);
    }

    public function triggerSwalAlertEvent(): void
    {
        $this->alertEvent('warning', 'Hapus Item?', 'Tindakan ini akan menghapus data.', 'confirmedDelete', ['id' => 42]);
    }

    public function render(): string
    {
        return '<div></div>';
    }
}
