<?php

namespace App\Livewire\Modals;

use App\Models\DetailPemohon;
use Illuminate\Contracts\Encryption\DecryptException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class ModalFilePreview extends Component
{
    #[Locked]
    public ?int $ids = null; // id DetailPemohon (sudah didecrypt)

    #[Locked]
    public ?string $collection = null; // nama koleksi Spatie

    public bool $readyToLoad = false; // sentinel lazy load

    public bool $loadingMedia = false;

    /** @var array<int, array{name:string,url:string}> */
    public array $media = [];

    /** whitelist koleksi yang diizinkan */
    protected array $allowedCollections = [
        'upload_syarat_krk',
        'krk',
        'berita_acara',
        // tambahkan yang lain jika perlu
    ];

    /** kunci untuk mencegah muat ulang identik */
    #[Locked]
    public ?string $loadedKey = null;

    public function render()
    {
        return view('livewire.modals.modal-file-preview', [
            'collectionTitle' => $this->beautifyCollectionName($this->collection),
        ]);
    }

    /**
     * Dipanggil oleh wire:init pada sentinel di Blade.
     * Tugasnya hanya mengaktifkan readyToLoad lalu memuat media sekali.
     */
    public function loadPosts(): void
    {
        // aktifkan readyToLoad lalu muat media
        $this->readyToLoad = true;
        $this->loadMedia();
    }

    #[On('modal-file-preview')]
    public function OpenModal($ids = null, $collection = null): void
    {
        // set parameter aman (decrypt & whitelist)
        if ($ids) {
            try {
                $this->ids = decrypt($ids);
            } catch (DecryptException $e) {
                $this->dispatch('toast', type: 'error', message: 'ID tidak valid.');

                return;
            }
        }
        if ($collection) {
            $this->collection = $collection;
        }

        if ($this->collection && ! in_array($this->collection, $this->allowedCollections, true)) {
            $this->dispatch('toast', type: 'error', message: 'Koleksi dokumen tidak dikenali.');

            return;
        }

        // JANGAN panggil loadMedia() di sini agar tidak double-load.
        // Biarkan wire:init (loadPosts) yang memanggil saat modal tampil.
        // Namun reset sentinel agar siap load lagi untuk ID berbeda.
        $this->readyToLoad = false;

        // buka modal via JS
        $this->dispatch('open-modal', targetId: 'modalFilePreview');
    }

    /** Loader utama (aman dipanggil berkali-kali) */
    public function loadMedia(): void
    {
        if (! $this->ids || ! $this->collection) {
            $this->media = [];

            return;
        }

        // Cegah muat ulang identik
        $key = $this->ids.'|'.$this->collection;
        if ($this->loadedKey === $key && ! empty($this->media)) {
            return;
        }
        $this->loadedKey = $key;

        $this->loadingMedia = true;
        try {
            $item = DetailPemohon::find($this->ids);
            if (! $item) {
                $this->media = [];
                $this->dispatch('toast', type: 'warning', message: 'Data pemohon tidak ditemukan.');

                return;
            }

            $medias = $item->getMedia($this->collection) ?? collect();

            $this->media = $medias
                ->unique('file_name')
                ->map(fn ($m) => [
                    'name' => $m->file_name,
                    'url' => $m->getUrl(),
                ])
                ->values()
                ->all();
        } finally {
            $this->loadingMedia = false;
        }
    }

    #[On('TriggerWhenClosedModals')]
    public function TriggerWhenClosedModals(): void
    {
        // Reset properti terkait modal saja (jangan reset whitelist)
        $this->reset();
        $this->dispatch('resetSelect2Modal');
    }

    private function beautifyCollectionName(?string $name): string
    {
        if (! $name) {
            return 'File Preview';
        }

        // ubah underscore ke spasi
        $label = str_replace('_', ' ', $name);

        // kapitalisasi setiap kata
        $label = ucwords($label);

        return $label;
    }
}
